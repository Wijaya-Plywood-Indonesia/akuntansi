<?php

namespace App\Filament\Resources\JurnalPembantuHeaders\Tables;

use App\Models\JurnalPembantuHeader;
use App\Services\NomorJurnalService;
use App\Services\PostingJurnalPembantuService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class JurnalPembantuHeadersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                // ── ① No. JP ──────────────────────────────────────────────
                TextColumn::make('no_jurnal_pembantu')
                    ->label('No. JP')
                    ->sortable()
                    ->searchable()
                    ->alignCenter()
                    ->weight('bold')
                    ->width('70px'),

                // ── ② No. Jurnal  +  Tanggal · Jenis Transaksi (stacked) ──
                TextColumn::make('jurnal')
                    ->label('No. Jurnal')
                    // Jurnal Desember dst.: nomor bulanan (reset tiap tanggal 1) setelah diposting;
                    // sebelum diposting tampil "draft <nomor sementara>". Jurnal lama: nomor lama.
                    ->formatStateUsing(fn ($state, $record) => \App\Support\NomorJurnalBulanan::tampilHeader($state, $record->tgl_transaksi))
                    ->sortable()
                    ->searchable()
                    ->weight('bold')
                    ->description(
                        fn ($record) => ($record->tgl_transaksi
                                ? $record->tgl_transaksi->format('d/m/Y')
                                : '—')
                            .'  ·  '
                            .(JurnalPembantuHeader::JENIS[$record->jenis_transaksi] ?? $record->jenis_transaksi)
                    )
                    ->width('150px'),

                // ── ③ Kode Akun  +  Nama Akun (stacked) ──────────────────
                TextColumn::make('no_akun')
                    ->label('Akun')
                    ->searchable()
                    ->weight('semibold')
                    ->copyable()
                    ->copyMessage('Kode akun disalin ✓')
                    ->description(fn ($record) => $record->nama_akun ?? '—')
                    ->width('210px'),

                // ── ④ Keterangan (terpotong + tooltip full) ───────────────
                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    // Kayu masuk: "Sanip | Seri 575" (tampilan saja; teks asli di tooltip)
                    ->formatStateUsing(fn ($state, $record) => \App\Support\JurnalMasukFormatter::ringkasKeterangan(
                        $record->no_dokumen, null, $record->keterangan
                    ) ?? \App\Support\KeteranganOtomatis::bersihkan($state))
                    ->limit(55)
                    ->tooltip(fn ($record) => (strlen((string) $record->keterangan) > 55
                        || \App\Support\JurnalMasukFormatter::isMasuk($record->no_dokumen))
                        ? $record->keterangan
                        : null
                    )
                    ->wrap()
                    ->searchable(),

                // ── ④b Barang (BARU) ──────────────────────────────────────
                // Menampilkan [kode] nama barang dari id_barang tiap item aktif.
                // Kosong => "— kosong —". Relasi 'barang' di-eager-load lewat
                // modifyQueryUsing di bagian bawah (tanpa N+1).
                TextColumn::make('status_id_barang')
                    ->label('Barang')
                    ->state(function ($record) {
                        return $record->items
                            ->filter(fn ($i) => $i->id_barang)
                            ->map(fn ($i) => $i->barang
                                ? $i->barang->nama_barang
                                : "ID {$i->id_barang} (barang tidak ditemukan)")
                            ->unique()
                            ->values()
                            ->all();
                    })
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('— kosong —')
                    ->wrap(),
                // ── ⑤ D / K  (badge berwarna) ─────────────────────────────
                TextColumn::make('map')
                    ->label('D/K')
                    ->badge()
                    ->alignCenter()
                    ->color(fn ($state) => strtolower($state) === 'd' ? 'info' : 'warning')
                    ->formatStateUsing(fn ($state) => strtolower($state) === 'd' ? '▲ Debet' : '▼ Kredit')
                    ->width('105px'),

                // ── ⑥ Total Nilai ─────────────────────────────────────────
                TextColumn::make('total_nilai')
                    ->label('Total Nilai')
                    ->money('IDR')
                    ->sortable()
                    ->alignRight()
                    ->weight('bold')
                    ->color(fn ($record) => strtolower($record->map) === 'd' ? 'info' : 'warning')
                    ->width('165px'),

                // ── ⑦ Status (badge berwarna) ─────────────────────────────
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->alignCenter()
                    ->color(fn ($state) => match ($state) {
                        'draft' => 'gray',
                        'diposting' => 'success',
                        'dibalik' => 'warning',
                        'dibatalkan' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => JurnalPembantuHeader::STATUSES[$state] ?? $state)
                    ->width('110px'),

                // ── Kolom tersembunyi (bisa dinyalakan via kolom toggle) ──
                TextColumn::make('no_dokumen')
                    ->label('No. Dokumen')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('modul_asal')
                    ->label('Modul Asal')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('dibuatOleh.name')
                    ->label('Dibuat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(JurnalPembantuHeader::STATUSES),

                SelectFilter::make('jenis_transaksi')
                    ->label('Jenis Transaksi')
                    ->options(JurnalPembantuHeader::JENIS),

                SelectFilter::make('map')
                    ->label('Posisi D/K')
                    ->options(JurnalPembantuHeader::MAP),

                // ── Filter ID Barang ─────────────────────────────────────
                SelectFilter::make('id_barang_status')
                    ->label('ID Barang')
                    ->options([
                        'terisi' => 'Semua item terisi',
                        'sebagian' => 'Sebagian terisi',
                        'kosong' => 'Semua kosong',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'terisi' => $query
                                ->whereHas('items', fn ($q) => $q->where('status', true))
                                ->whereDoesntHave(
                                    'items',
                                    fn ($q) => $q->where('status', true)->whereNull('id_barang')
                                ),
                            'kosong' => $query
                                ->whereHas('items', fn ($q) => $q->where('status', true))
                                ->whereDoesntHave(
                                    'items',
                                    fn ($q) => $q->where('status', true)->whereNotNull('id_barang')
                                ),
                            'sebagian' => $query
                                ->whereHas('items', fn ($q) => $q->where('status', true)->whereNull('id_barang'))
                                ->whereHas('items', fn ($q) => $q->where('status', true)->whereNotNull('id_barang')),
                            default => $query,
                        };
                    }),

                Filter::make('tgl_transaksi')
                    ->form([
                        DatePicker::make('dari')
                            ->label('Dari Tanggal'),

                        DatePicker::make('sampai')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(
                        fn (Builder $query, array $data): Builder => $query
                            ->when(
                                $data['dari'] ?? null,
                                fn ($q, $v) => $q->whereDate('tgl_transaksi', '>=', $v)
                            )
                            ->when(
                                $data['sampai'] ?? null,
                                fn ($q, $v) => $q->whereDate('tgl_transaksi', '<=', $v)
                            )
                    ),
            ])
            ->actions([
                ViewAction::make()
                    ->label('Lihat'),

                EditAction::make()
                    ->label('Edit')
                    ->visible(
                        fn ($record) => $record->isDraft()
                    ),

                Action::make('posting')
                    ->label(
                        fn ($record) => "Posting #{$record->jurnal}"
                    )
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(function ($record) {
                        if (! $record->isDraft()) {
                            return false;
                        }

                        $idPertama = JurnalPembantuHeader::query()
                            ->where('jurnal', $record->jurnal)
                            ->where('status', JurnalPembantuHeader::STATUS_DRAFT)
                            ->min('id');

                        return (int) $record->id === (int) $idPertama;
                    })
                    ->requiresConfirmation()
                    ->modalHeading(
                        fn ($record) => "Posting Jurnal No. {$record->jurnal}"
                    )
                    ->modalDescription(function ($record) {
                        $headers = JurnalPembantuHeader::query()
                            ->where('jurnal', $record->jurnal)
                            ->get();

                        $totalD = $headers->where('map', 'd')->sum('total_nilai');
                        $totalK = $headers->where('map', 'k')->sum('total_nilai');

                        $balance = abs($totalD - $totalK) < 0.0001;

                        return
                            "Jumlah Baris: {$headers->count()} | ".
                            'Debit: Rp '.number_format($totalD, 0, ',', '.').' | '.
                            'Kredit: Rp '.number_format($totalK, 0, ',', '.').' | '.
                            'Status: '.($balance ? '✓ Balance' : '✗ Tidak Balance');
                    })
                    ->modalSubmitActionLabel('Ya, Posting')
                    ->action(function ($record) {
                        try {
                            app(PostingJurnalPembantuService::class)->postingByNomorJurnal($record->jurnal, Auth::id());

                            Notification::make()
                                ->success()
                                ->title('Berhasil Diposting')
                                ->body('Jurnal berhasil diposting.')
                                ->send();
                        } catch (Throwable $e) {
                            report($e);
                            Notification::make()
                                ->danger()
                                ->title('Gagal Posting')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Action::make('balik')
                    ->label('Balik')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(function ($record) {
                        if (! $record->isPosted() || $record->adalah_jurnal_balik) {
                            return false;
                        }

                        $idPertama = JurnalPembantuHeader::query()
                            ->where('jurnal', $record->jurnal)
                            ->where('status', JurnalPembantuHeader::STATUS_DIPOSTING)
                            ->min('id');

                        return (int) $record->id === (int) $idPertama;
                    })
                    ->requiresConfirmation()
                    ->modalHeading(
                        fn ($record) => "Buat Jurnal Balik No. {$record->jurnal}"
                    )
                    ->modalSubmitActionLabel('Ya, Buat')
                    ->action(function ($record) {
                        try {
                            DB::transaction(function () use ($record) {
                                $headers = JurnalPembantuHeader::query()
                                    ->with([
                                        'items' => fn ($q) => $q->where('status', true),
                                    ])
                                    ->where('jurnal', $record->jurnal)
                                    ->where('status', JurnalPembantuHeader::STATUS_DIPOSTING)
                                    ->orderBy('map')
                                    ->orderBy('id')
                                    ->lockForUpdate()
                                    ->get();

                                if ($headers->isEmpty()) {
                                    throw new \Exception('Data posting tidak ditemukan.');
                                }

                                $sudahDibalik = $headers
                                    ->where('status', JurnalPembantuHeader::STATUS_DIBALIK)
                                    ->count();

                                if ($sudahDibalik > 0) {
                                    throw new \Exception('Jurnal sudah dibalik sebelumnya.');
                                }

                                $nums = NomorJurnalService::nextJurnalDanNoJP();
                                $nomorJurnalBaru = $nums['jurnal'];
                                $noJPBaru = $nums['no_jp'];

                                foreach ($headers as $header) {
                                    $headerBaru = JurnalPembantuHeader::create([
                                        'no_jurnal_pembantu' => $noJPBaru++,
                                        'tgl_transaksi' => now()->format('Y-m-d'),
                                        'jenis_transaksi' => 'balik',
                                        'modul_asal' => $header->modul_asal,
                                        'jurnal' => $nomorJurnalBaru,
                                        'no_akun' => $header->no_akun,
                                        'nama_akun' => $header->nama_akun,
                                        // Jurnal balik SENGAJA membalik posisi D<->K.
                                        'map' => strtolower($header->map) === 'd' ? 'k' : 'd',
                                        'keterangan' => 'BALIK: '.$header->keterangan,
                                        'no_dokumen' => $header->no_dokumen,
                                        'total_nilai' => $header->total_nilai,
                                        'status' => JurnalPembantuHeader::STATUS_DRAFT,
                                        'adalah_jurnal_balik' => true,
                                        'membalik_id' => $header->id,
                                        'dibuat_oleh' => Auth::id() ?? 1,
                                    ]);

                                    foreach ($header->items as $item) {
                                        $headerBaru->items()->create([
                                            'urut' => $item->urut,
                                            'jenis_pihak' => $item->jenis_pihak,
                                            'nama_pihak' => $item->nama_pihak,
                                            'nama_barang' => $item->nama_barang,
                                            'no_dokumen' => $item->no_dokumen,
                                            'no_referensi' => $item->no_referensi,
                                            'keterangan' => $item->keterangan,
                                            'banyak' => $item->banyak,
                                            'm3' => $item->m3,
                                            'harga' => $item->harga,
                                            'jumlah' => $item->jumlah,
                                            'shadow_harga' => $item->shadow_harga ?? $item->harga,
                                            'shadow_jumlah' => $item->shadow_jumlah ?? $item->jumlah,
                                            'hit_kbk' => $item->hit_kbk,
                                            'status' => true,
                                            'created_by' => Auth::id() ?? 1,
                                        ]);
                                    }

                                    $header->update([
                                        'status' => JurnalPembantuHeader::STATUS_DIBALIK,
                                    ]);
                                }
                            }, 5);

                            Notification::make()
                                ->success()
                                ->title('Berhasil')
                                ->body('Jurnal balik berhasil dibuat.')
                                ->send();
                        } catch (Throwable $e) {
                            report($e);
                            Notification::make()
                                ->danger()
                                ->title('Gagal')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                DeleteAction::make()
                    ->visible(
                        fn ($record) => $record->isDraft()
                    ),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            // Urut per nomor jurnal (terbaru di atas), lalu berdasarkan id asli
            // supaya No. JP tampil berurutan sesuai urutan pencatatan.
            // Item aktif + relasi barang di-eager-load untuk kolom "Barang".
            ->modifyQueryUsing(
                fn (Builder $query) => $query
                    ->with([
                        'items' => fn ($q) => $q
                            ->where('status', true)
                            ->with('barang:id,kode_barang,nama_barang'),
                    ])
                    ->orderByDesc('jurnal')
                    ->orderBy('id')
            );
    }
}
