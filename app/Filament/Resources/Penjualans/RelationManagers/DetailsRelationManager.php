<?php

namespace App\Filament\Resources\Penjualans\RelationManagers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\SubAnakAkun;
use App\Services\StokPenyesuaianService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Subtotal mengikuti dasar hitung: Per M3 -> kubikasi, Per Qty -> qty.
     * Mendukung presisi DPP Excel saat transaksi menggunakan PPN ON (sama seperti di ERP).
     */
    public static function hitungSubtotal($hargaJual, $qty, $kubikasi, $hitungDari, $potongan, float $ppnPersen = 0, bool $pakaiPpn = false): float
    {
        $multiplier = ($hitungDari ?? 'qty') === 'm3'
            ? (float) $kubikasi
            : (float) $qty;

        $qtyFloat = (float) $qty;
        $hargaFloat = (float) $hargaJual;
        $potonganFloat = (float) $potongan;

        if ($pakaiPpn && $ppnPersen > 0) {
            $factors = array_unique([1 + ($ppnPersen / 100), 1.11, 1.12]);
            foreach ($factors as $f) {
                if ($f <= 1) continue;
                $inc = $hargaFloat * $f;
                $roundInc = round($inc);
                if (abs($inc - $roundInc) < 0.05) {
                    $baseSub = round(($multiplier * $roundInc) / $f, 2);
                    return max(0, $baseSub - ($qtyFloat * $potonganFloat));
                }
            }
        }

        return max(0, round(($multiplier * $hargaFloat) - ($qtyFloat * $potonganFloat), 2));
    }

    /**
     * Hitung subtotal dengan membaca konfigurasi PPN dari header Penjualan.
     */
    protected function hitungSubtotalPenjualan($hargaJual, $qty, $kubikasi, $hitungDari, $potongan): float
    {
        $penjualan = $this->getOwnerRecord();
        $ppnPersen = (float) ($penjualan?->ppn_persen ?? 0);

        return static::hitungSubtotal(
            $hargaJual,
            $qty,
            $kubikasi,
            $hitungDari,
            $potongan,
            $ppnPersen,
            $ppnPersen > 0
        );
    }

    /**
     * Sinkronkan sub_total, ppn_nominal, total, dan kembalian pada header Penjualan
     * setelah detail ditambah, diubah, atau dihapus.
     */
    protected function syncPenjualanTotal(): void
    {
        $penjualan = $this->getOwnerRecord();
        if (! $penjualan) {
            return;
        }

        $subTotal = (float) $penjualan->details()->sum('subtotal');
        $ppnPersen = (float) ($penjualan->ppn_persen ?? 0);
        $ppnNominal = $ppnPersen > 0 ? round(($subTotal * $ppnPersen) / 100, 2) : 0;
        $ongkir = (float) ($penjualan->ongkir ?? 0);
        $totalAkhir = $subTotal + $ppnNominal + $ongkir;

        $updateData = [
            'sub_total' => $subTotal,
            'ppn_nominal' => $ppnNominal,
            'total' => $totalAkhir,
        ];

        if ((float) ($penjualan->bayar ?? 0) > 0) {
            $updateData['kembalian'] = max(0, (float) $penjualan->bayar - $totalAkhir);
        }

        $penjualan->update($updateData);
    }
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                /* ======================================================
             | DATA BARANG
             ====================================================== */
                Section::make('Data Barang')
                    ->columns(1)
                    ->components([
                        Select::make('barang_id')
                            ->label('Barang')
                            ->relationship(
                                'barang',
                                'nama_barang',
                                modifyQueryUsing: function (Builder $query, $operation) {
                                    // Jika sedang EDIT, jangan filter query agar data yang sudah terpilih tetap muncul
                                    if ($operation === 'edit') {
                                        return $query;
                                    }

                                    $user = auth()->user();
                                    $tokoUser = $user?->tokoUtama()->first();

                                    // Jika user memiliki toko utama dan ada record stok toko, gunakan filter toko
                                    if ($tokoUser) {
                                        $penjualan = $this->getOwnerRecord();
                                        $barangQuery = StokPenyesuaianService::queryBarangByToko($tokoUser->id_toko, $penjualan->id);
                                        return $query->fromSub($barangQuery, 'barangs');
                                    }

                                    // Fallback: tampilkan semua barang
                                    return $query;
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                if (!$state) {
                                    return;
                                }

                                $barang = Barang::with('satuan')->find($state);

                                $set('satuan', $barang?->satuan?->nama_satuan ?? '-');
                                $set('harga_awal', $barang->harga_jual ?? 0);
                                $set('harga_jual', $barang->harga_jual ?? 0);

                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $barang->harga_jual,
                                        $get('qty') ?? 1,
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan') ?? 0
                                    )
                                );
                            })
                            ->required(),
                        TextInput::make('satuan')
                            ->label('Satuan')
                            ->disabled()
                            ->dehydrated(),
                    ]),

                /* ======================================================
                 | QTY & HARGA
                 ====================================================== */
                Section::make('Qty & Harga')
                    ->columns(1)
                    ->components([

                        TextInput::make('qty')
                            ->label('Qty')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required()
                            ->live(onBlur: true) // 🔥 Menambahkan Live agar reaktif
                            ->afterStateUpdated(
                                fn($get, $set) =>
                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $get('harga_jual'),
                                        $get('qty'),
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan')
                                    )
                                )
                            ),

                        TextInput::make('kubikasi')
                            ->label('M³ (Kubikasi)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                fn($get, $set) =>
                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $get('harga_jual'),
                                        $get('qty'),
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan')
                                    )
                                )
                            ),

                        TextInput::make('mm')
                            ->label('MM / Keterangan')
                            ->placeholder('mis. 18 / 4 dim')
                            ->maxLength(150),

                        Select::make('hitung_dari')
                            ->label('Dasar Harga')
                            ->options([
                                'qty' => 'Per Qty',
                                'm3' => 'Per M³',
                            ])
                            ->default('qty')
                            ->required()
                            ->live()
                            ->afterStateUpdated(
                                fn($get, $set) =>
                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $get('harga_jual'),
                                        $get('qty'),
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan')
                                    )
                                )
                            ),

                        TextInput::make('harga_jual')
                            ->label('Harga Jual')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->dehydrated()
                            ->required()
                            ->live(onBlur: true) // 🔥 Menambahkan Live agar reaktif
                            ->afterStateUpdated(
                                fn($get, $set) =>
                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $get('harga_jual'),
                                        $get('qty'),
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan')
                                    )
                                )
                            ),
                    ]),

                /* ======================================================
                 | POTONGAN & SUBTOTAL
                 ====================================================== */
                Section::make('Potongan & Subtotal')
                    ->columns(1)
                    ->components([

                        TextInput::make('potongan')
                            ->label('Potongan')
                            ->numeric()
                            ->live(onBlur: true) // 🔥 Menambahkan Live agar reaktif
                            ->prefix('Rp')
                            ->default(
                                function () {
                                    $penjualan = $this->getOwnerRecord();
                                    return $penjualan && $penjualan->is_member != true ? 0 : 5000;
                                }
                            )
                            ->afterStateUpdated(
                                fn($get, $set) =>
                                $set(
                                    'subtotal',
                                    static::hitungSubtotal(
                                        $get('harga_jual'),
                                        $get('qty'),
                                        $get('kubikasi'),
                                        $get('hitung_dari'),
                                        $get('potongan')
                                    )
                                )
                            ),



                        TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated()
                            ->extraInputAttributes(['class' => 'font-bold text-lg']),

                    ]),

                /* ======================================================
                 | KETERANGAN
                 ====================================================== */
                Section::make('Keterangan')
                    ->components([

                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(4)
                            ->placeholder('Tambahkan catatan jika ada...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('no_nota')
            ->columns([

                TextColumn::make('nama_barang')
                    ->label('Barang')
                    ->getStateUsing(fn ($record) => $record->barang?->nama_barang ?? $record->nama_barang ?? '-')
                    ->description(function ($record) {
                        if (!empty($record->barang_id)) {
                            return null;
                        }

                        return $record->kategori_barang === 'custom'
                            ? 'Barang Lain-lain / Manual (klik untuk buat master)'
                            : 'Belum terhubung master barang (klik untuk buat master)';
                    })
                    ->color(fn ($record) => empty($record->barang_id) ? 'warning' : null)
                    ->action(function ($record, $livewire): void {
                        if (empty($record->barang_id)) {
                            $livewire->mountTableAction('hubungkanMasterBarang', $record->getKey());
                        }
                    })
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('nama_barang', 'like', "%{$search}%")
                              ->orWhereHas('barang', fn ($q) => $q->where('nama_barang', 'like', "%{$search}%"));
                    })
                    ->sortable(),

                TextColumn::make('satuan')
                    ->label('Satuan')
                    ->alignCenter(),

                TextColumn::make('qty')
                    ->label('Qty')
                    ->numeric()
                    ->alignCenter(),

                TextColumn::make('kubikasi')
                    ->label('M³')
                    ->numeric(decimalPlaces: 4)
                    ->alignCenter(),

                TextColumn::make('mm')
                    ->label('MM / Ket')
                    ->placeholder('-')
                    ->alignCenter(),

                TextColumn::make('hitung_dari')
                    ->label('Dasar Harga')
                    ->badge()
                    ->formatStateUsing(fn($state) => $state === 'm3' ? 'Per M³' : 'Per Qty')
                    ->color(fn($state) => $state === 'm3' ? 'warning' : 'gray')
                    ->alignCenter(),

                TextColumn::make('harga_awal')
                    ->label('Harga Awal')
                    ->money('IDR', locale: 'id')
                    ->alignRight(),

                TextColumn::make('harga_jual')
                    ->label('Harga Jual')
                    ->money('IDR', decimalPlaces: 2, locale: 'id')
                    ->alignRight(),

                TextColumn::make('potongan')
                    ->label('Potongan')
                    ->money('IDR', locale: 'id')
                    ->placeholder('0')
                    ->alignRight(),

                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->weight('bold'),

                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40)
                    ->placeholder('Tidak Ada')
                    ->tooltip(fn($state) => $state)
                    ->wrap(),


            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(function () {
                        $penjualan = $this->getOwnerRecord();

                        if (!$penjualan) {
                            return false;
                        }

                        return ! in_array($penjualan->status_transaksi, ['LUNAS', 'DIBATALKAN'], true);
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        try {
                            $barang = Barang::find($data['barang_id']);
                            $penjualan = $this->getOwnerRecord();

                            $data['penjualan_id'] = $penjualan->id;
                            $data['nama_barang'] = $barang->nama_barang;
                            $data['harga_awal'] = $barang->harga_jual;
                            $data['qty'] = (int) $data['qty'];
                            // $data['potongan'] = ($data['potongan'] ?? 0) * ($data['qty'] ?? 1);

                            if (($data['hitung_dari'] ?? 'qty') === 'm3' && (float) ($data['kubikasi'] ?? 0) <= 0) {
                                throw ValidationException::withMessages([
                                    'kubikasi' => 'Kubikasi (M³) harus diisi untuk dasar harga Per M³.',
                                ]);
                            }

                            $penjualan = $this->getOwnerRecord();
                            $ppnPersen = (float) ($penjualan?->ppn_persen ?? 0);
                            $pakaiPpn = $ppnPersen > 0;

                            $subtotalCek = static::hitungSubtotal(
                                $data['harga_jual'] ?? 0,
                                $data['qty'] ?? 0,
                                $data['kubikasi'] ?? 0,
                                $data['hitung_dari'] ?? 'qty',
                                $data['potongan'] ?? 0,
                                $ppnPersen,
                                $pakaiPpn
                            );

                            if ($subtotalCek < 0) {
                                throw ValidationException::withMessages([
                                    'subtotal' => 'Subtotal tidak boleh kurang dari 0.',
                                ]);
                            }

                            $data['subtotal'] = $subtotalCek;
                        } catch (ValidationException $e) {

                            Notification::make()
                                ->title('Pembelian Tidak Wajar')
                                ->body('Subtotal hasil perhitungan kurang dari atau sama dengan 0 maupun potongan yang tidak wajar')
                                ->danger()
                                ->send();

                            throw $e; // ❗ penting: hentikan submit
                        }

                        return $data;
                    })
                    ->after(fn () => $this->syncPenjualanTotal()),
            ])
            ->recordActions([
                Action::make('hubungkanMasterBarang')
                    ->label('Buat Master Barang')
                    ->icon('heroicon-o-plus-circle')
                    ->color('warning')
                    ->visible(fn ($record) => empty($record->barang_id))
                    ->modalHeading('Buat Master Barang Baru')
                    ->modalDescription(fn ($record) => "Barang \"{$record->nama_barang}\" belum terhubung ke master barang. Lengkapi data di bawah untuk membuat master barang baru dan menghubungkannya.")
                    ->form(function ($record) {
                        $akunList = SubAnakAkun::query()
                            ->orderBy('kode_sub_anak_akun')
                            ->get(['id', 'kode_sub_anak_akun', 'nama_sub_anak_akun']);

                        $akunOptions = $akunList
                            ->mapWithKeys(fn ($a) => [$a->id => "{$a->kode_sub_anak_akun} - {$a->nama_sub_anak_akun}"])
                            ->all();

                        $defaultAkunPendapatan = $akunList->firstWhere('kode_sub_anak_akun', '4002.0')?->id;
                        $defaultAkunHpp = $akunList->firstWhere('kode_sub_anak_akun', '5069.1')?->id;

                        return [
                            TextInput::make('nama_barang')
                                ->label('Nama Barang')
                                ->default($record->nama_barang)
                                ->required()
                                ->maxLength(255),
                            TextInput::make('kode_barang')
                                ->label('Kode Barang (Opsional)')
                                ->maxLength(100),
                            Select::make('id_kategori')
                                ->label('Kategori')
                                ->options(Kategori::pluck('nama_kategori', 'id'))
                                ->searchable()
                                ->preload(),
                            Select::make('id_satuan')
                                ->label('Satuan')
                                ->options(Satuan::pluck('nama_satuan', 'id'))
                                ->searchable()
                                ->preload(),
                            TextInput::make('harga_beli')
                                ->label('Harga Beli / HPP')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->required(),
                            TextInput::make('harga_jual')
                                ->label('Harga Jual')
                                ->numeric()
                                ->prefix('Rp')
                                ->default((float) ($record->harga_jual ?? 0))
                                ->required(),
                            Select::make('id_sub_anak_akun')
                                ->label('Akun Persediaan')
                                ->options($akunOptions)
                                ->searchable(),
                            Select::make('akun_pendapatan_id')
                                ->label('Akun Pendapatan')
                                ->options($akunOptions)
                                ->default($defaultAkunPendapatan)
                                ->searchable(),
                            Select::make('akun_hpp_id')
                                ->label('Akun HPP')
                                ->options($akunOptions)
                                ->default($defaultAkunHpp)
                                ->searchable(),
                        ];
                    })
                    ->action(function ($record, array $data): void {
                        $kodeBarang = filled($data['kode_barang'] ?? null)
                            ? trim((string) $data['kode_barang'])
                            : 'BRG-' . date('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));

                        $barang = Barang::create([
                            'nama_barang' => $data['nama_barang'],
                            'kode_barang' => $kodeBarang,
                            'id_kategori' => $data['id_kategori'] ?? null,
                            'id_satuan' => $data['id_satuan'] ?? null,
                            'harga_beli' => (float) ($data['harga_beli'] ?? 0),
                            'harga_jual' => (float) ($data['harga_jual'] ?? 0),
                            'id_sub_anak_akun' => $data['id_sub_anak_akun'] ?? null,
                            'akun_pendapatan_id' => $data['akun_pendapatan_id'] ?? null,
                            'akun_hpp_id' => $data['akun_hpp_id'] ?? null,
                            'is_active' => true,
                        ]);

                        $record->update([
                            'barang_id' => $barang->id,
                            'nama_barang' => $barang->nama_barang,
                            'kategori_barang' => null,
                        ]);

                        Notification::make()
                            ->title('Master Barang Dibuat')
                            ->body("Barang \"{$barang->nama_barang}\" berhasil dibuat dan dihubungkan ke detail penjualan ini.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        try {
                            $barang = Barang::find($data['barang_id']);
                            if ($barang) {
                                $data['nama_barang'] = $barang->nama_barang;
                                $data['harga_awal'] = $barang->harga_jual;
                            }
                            $data['qty'] = (int) $data['qty'];

                            if (($data['hitung_dari'] ?? 'qty') === 'm3' && (float) ($data['kubikasi'] ?? 0) <= 0) {
                                throw ValidationException::withMessages([
                                    'kubikasi' => 'Kubikasi (M³) harus diisi untuk dasar harga Per M³.',
                                ]);
                            }

                            $penjualan = $this->getOwnerRecord();
                            $ppnPersen = (float) ($penjualan?->ppn_persen ?? 0);
                            $pakaiPpn = $ppnPersen > 0;

                            $subtotalCek = static::hitungSubtotal(
                                $data['harga_jual'] ?? 0,
                                $data['qty'] ?? 0,
                                $data['kubikasi'] ?? 0,
                                $data['hitung_dari'] ?? 'qty',
                                $data['potongan'] ?? 0,
                                $ppnPersen,
                                $pakaiPpn
                            );

                            if ($subtotalCek < 0) {
                                throw ValidationException::withMessages([
                                    'subtotal' => 'Subtotal tidak boleh kurang dari 0.',
                                ]);
                            }

                            $data['subtotal'] = $subtotalCek;
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Perhitungan Tidak Valid')
                                ->body('Subtotal hasil perhitungan kurang dari atau sama dengan 0.')
                                ->danger()
                                ->send();

                            throw $e;
                        }

                        return $data;
                    })
                    ->after(fn () => $this->syncPenjualanTotal()),
                DeleteAction::make()
                    ->after(fn () => $this->syncPenjualanTotal()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn () => $this->syncPenjualanTotal()),
                ]),
            ]);
    }
}