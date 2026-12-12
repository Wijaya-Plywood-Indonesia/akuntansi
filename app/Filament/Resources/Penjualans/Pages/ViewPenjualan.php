<?php

namespace App\Filament\Resources\Penjualans\Pages;

use App\Filament\Pages\PelunasanPenjualan;
use App\Filament\Resources\Penjualans\Actions\BatalkanPenjualanAction;
use App\Filament\Resources\Penjualans\PenjualanResource;
use App\Filament\Resources\Penjualans\RelationManagers\DetailsRelationManager;
use App\Models\JurnalPembantuHeader;
use App\Models\JurnalUmum;
use App\Models\Penjualan;
use App\Services\JurnalBalikService;
use App\Services\JurnalPenjualanTriplekService;
use App\Services\PenjualanPelunasanService;
use App\Services\Penjualans\SyncPenjualanService;
use App\Services\StokPenyesuaianService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Throwable;

class ViewPenjualan extends ViewRecord
{
    protected static string $resource = PenjualanResource::class;

    /**
     * Mapping jenis_transaksi (dipilih di POS) -> status_transaksi otomatis
     * saat tombol "Validasi Transaksi" diklik.
     *
     * DP sengaja DIPISAH dari PIUTANG murni (COD): DP di titik ini baru
     * sebatas Uang Muka (kewajiban), belum ada Piutang maupun pengakuan
     * penjualan sama sekali — itu baru terjadi nanti di menu Pelunasan saat
     * barang benar-benar dikirim (lihat JurnalPenjualanTriplekService &
     * PenjualanPelunasanService).
     */
    public static function statusDariJenisTransaksi(?string $jenisTransaksi): string
    {
        return match ($jenisTransaksi) {
            'BAYAR_DIMUKA' => 'LUNAS',
            'DP' => 'DP',
            'COD' => 'PIUTANG',
            default => 'PIUTANG',
        };
    }

    /**
     * Status-status yang berarti transaksi ini SUDAH divalidasi sekali
     * (apapun hasilnya) — dipakai untuk menyembunyikan tombol "Validasi
     * Transaksi" supaya tidak bisa diklik dobel (yang akan bikin jurnal
     * DP/Piutang/Penjualan ke-posting 2x).
     */
    private const STATUS_SUDAH_DIVALIDASI = ['LUNAS', 'DP', 'PIUTANG', 'DIBATALKAN'];

    /**
     * Jenis transaksi yang uangnya masuk LEWAT menu Pelunasan. Untuk jenis
     * ini, "Bayar" tidak boleh diubah dari Sinkronkan Data.
     */
    private const JENIS_BAYAR_TERKUNCI = ['COD', 'DP'];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pelunasan')
                ->label('Pelunasan')
                ->icon('heroicon-o-credit-card')
                ->color('primary')
                ->visible(fn ($record) => app(PenjualanPelunasanService::class)->bisaDilunasi($record))
                ->url(fn ($record) => PelunasanPenjualan::getUrl(['penjualan_id' => $record->id])),

            // ✅ ACTION: VALIDASI TRANSAKSI
            Action::make('validasi_transaksi')
                ->label('Validasi Transaksi')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->visible(
                    fn ($record) => ! in_array($record->status_transaksi, self::STATUS_SUDAH_DIVALIDASI, true)
                )
                ->disabled(
                    fn ($record) => $record->user_id === filament()->auth()->id()
                        && ! filament()->auth()->user()->hasRole('super_admin')
                )
                ->modalHeading('Validasi Transaksi')
                ->modalSubmitActionLabel('Simpan Validasi')
                ->form(fn ($record) => [
                    TextInput::make('validator_name')
                        ->label('Validator')
                        ->default(fn () => filament()->auth()->user()->name)
                        ->disabled()
                        ->dehydrated(false),

                    Placeholder::make('status_preview')
                        ->label('Status Transaksi (otomatis)')
                        ->content(function () use ($record) {
                            $status = self::statusDariJenisTransaksi($record->jenis_transaksi);
                            $keterangan = match ($record->jenis_transaksi) {
                                'COD' => 'COD — belum ada uang masuk, seluruh nilai jadi Piutang & penjualan langsung diakui sekarang.',
                                'DP' => 'DP — mencatat Uang Muka Rp '.number_format($record->bayar).' yang diterima. Pengakuan penjualan & pengurangan stok menyusul di menu Pelunasan.',
                                'BAYAR_DIMUKA' => 'Bayar Dimuka — sudah lunas penuh, langsung diakui sebagai penjualan (LUNAS).',
                                default => 'Jenis transaksi tidak dikenali, cek data POS.',
                            };

                            return new HtmlString(
                                "<span class='font-bold'>{$status}</span><br><span class='text-xs text-gray-400'>{$keterangan}</span>"
                            );
                        }),
                ])
                ->action(function ($record) {
                    if (
                        $record->user_id === filament()->auth()->id()
                        && ! filament()->auth()->user()->hasRole('super_admin')
                    ) {
                        Notification::make()
                            ->title('Tidak boleh validasi transaksi sendiri')
                            ->danger()
                            ->send();

                        return;
                    }

                    if (in_array($record->status_transaksi, self::STATUS_SUDAH_DIVALIDASI, true)) {
                        Notification::make()
                            ->title('Transaksi sudah divalidasi')
                            ->body('Status transaksi ini sudah '.$record->status_transaksi.', tidak bisa divalidasi ulang.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $statusBaru = self::statusDariJenisTransaksi($record->jenis_transaksi);
                    $validatorId = filament()->auth()->id();

                    try {
                        DB::transaction(function () use ($record, $statusBaru, $validatorId) {
                            // Stok HANYA disesuaikan kalau penjualan benar-benar
                            // diakui SEKARANG (COD & BAYAR_DIMUKA — barang
                            // dianggap keluar sekarang). Untuk DP, barang belum
                            // tentu dikirim di titik ini — stok baru berkurang
                            // nanti saat Pelunasan.
                            if ($record->jenis_transaksi !== 'DP') {
                                app(StokPenyesuaianService::class)->lunas($record->id);
                            }

                            app(JurnalPenjualanTriplekService::class)
                                ->buatJurnalPenjualan($record, $validatorId);

                            $record->update([
                                'validated_by' => $validatorId,
                                'status_transaksi' => $statusBaru,
                            ]);
                        });
                    } catch (Throwable $e) {
                        Log::error('[ViewPenjualan::validasi_transaksi] Gagal memvalidasi transaksi', [
                            'penjualan_id' => $record->id,
                            'no_nota' => $record->no_nota ?? null,
                            'status_baru' => $statusBaru,
                            'validator_id' => $validatorId,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);

                        Notification::make()
                            ->title('Gagal Validasi Transaksi')
                            ->body('Terjadi kesalahan saat memproses validasi: '.$e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Transaksi berhasil divalidasi')
                        ->success()
                        ->send();
                }),

            // 🚫 ACTION: BATALKAN PENJUALAN (jurnal dibalik otomatis, nota ditandai DIBATALKAN)
            BatalkanPenjualanAction::make(),

            // ❌ ACTION: BATAL VALIDASI (Termasuk Logika Auto-Post Jurnal Asli)
            Action::make('batal_validasi')
                ->label('Batal Validasi')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(
                    fn ($record) => ! empty($record->validated_by)
                        && filament()->auth()->user()->hasRole('super_admin')
                        && $record->status_transaksi === 'LUNAS'
                )
                ->action(function ($record) {
                    if (empty($record->validated_by)) {
                        Notification::make()
                            ->title('Transaksi belum divalidasi')
                            ->warning()
                            ->send();

                        return;
                    }

                    $userId = filament()->auth()->id();
                    $pesanNotif = 'Validasi telah dibatalkan.';

                    // FIX: Bungkus proses dalam try-catch agar error saat balik stok,
                    // posting jurnal asli, maupun pembuatan jurnal balik tertangkap rapi
                    // dan DB::transaction rollback otomatis, alih-alih meninggalkan
                    // data setengah jalan (mis. stok sudah dibalik tapi jurnal belum).
                    try {
                        DB::transaction(function () use ($record, $userId, &$pesanNotif) {
                            if ($record->status_transaksi === 'LUNAS') {
                                // 1. Balik stok
                                app(StokPenyesuaianService::class)
                                    ->batalLunas($record->id);

                                // 2. Logika Penyelamatan Jurnal Asli Jika Masih Draft
                                //
                                // FIX: modul_asal sekarang bisa 'penjualan_telur'
                                // (alur lama) ATAU 'penjualan_triplek' (alur baru
                                // via JurnalPenjualanTriplekService) — cari
                                // keduanya, jangan hardcode 1 modul saja, atau
                                // jurnal alur baru tidak akan pernah ketemu di sini.
                                $headersAsli = JurnalPembantuHeader::where('no_dokumen', $record->no_nota)
                                    ->where('adalah_jurnal_balik', false)
                                    ->whereIn('modul_asal', ['penjualan_telur', 'penjualan_triplek'])
                                    ->get();

                                $isMasihDraft = $headersAsli->contains(function ($header) {
                                    return $header->status === JurnalPembantuHeader::STATUS_DRAFT;
                                });

                                if ($isMasihDraft) {
                                    $nomorAsli = (int) $headersAsli->first()?->jurnal;
                                    $nomorFinal = $nomorAsli;

                                    // Geser nomor jika ternyata sudah dipakai
                                    if ($nomorAsli > 0 && JurnalUmum::where('jurnal', $nomorAsli)->exists()) {
                                        $nomorFinal = max(
                                            (int) (JurnalUmum::max('jurnal') ?? 0),
                                            (int) (JurnalPembantuHeader::max('jurnal') ?? 0)
                                        ) + 1;

                                        JurnalPembantuHeader::where('no_dokumen', $record->no_nota)
                                            ->where('adalah_jurnal_balik', false)
                                            ->whereIn('modul_asal', ['penjualan_telur', 'penjualan_triplek'])
                                            ->update(['jurnal' => $nomorFinal]);
                                    }

                                    // Posting ke Jurnal Umum
                                    foreach ($headersAsli as $header) {
                                        $itemsAktif = $header->items()->where('status', true)->get();
                                        $totalBanyak = (float) $itemsAktif->sum('banyak');
                                        $totalM3 = (float) $itemsAktif->sum('m3');
                                        $totalNilaiHeader = (float) $header->total_nilai;

                                        $firstItem = $itemsAktif->first();
                                        $itemHitKbk = $firstItem?->hit_kbk;

                                        $hitKbk = '';
                                        $prefix = substr($header->no_akun, 0, 3);
                                        $isCashOrPayment = in_array($prefix, ['110', '111', '112', '113', '114', '210', '220', '230']);

                                        if (! $isCashOrPayment) {
                                            $hitKbk = 'b'; // default fallback

                                            if ($firstItem) {
                                                $b = (float) $firstItem->banyak;
                                                $m = (float) $firstItem->m3;
                                                $h = (float) $firstItem->harga;
                                                $j = (float) $firstItem->jumlah;

                                                if ($m > 0 && abs($j - ($m * $h)) < 0.01) {
                                                    $hitKbk = 'm';
                                                } elseif ($b > 0 && abs($j - ($b * $h)) < 0.01) {
                                                    $hitKbk = 'b';
                                                }
                                            }
                                        }

                                        if ($itemHitKbk === 'k') {
                                            $hitKbk = 'm';
                                        } elseif ($itemHitKbk === 'b') {
                                            $hitKbk = 'b';
                                        }

                                        if ($hitKbk === 'm') {
                                            $m3 = $totalM3;
                                            $banyak = $totalBanyak > 0 ? $totalBanyak : null;
                                            $harga = $totalM3 > 0 ? ($totalNilaiHeader / $totalM3) : $totalNilaiHeader;
                                        } elseif ($hitKbk === 'b') {
                                            $m3 = $totalM3 > 0 ? $totalM3 : null;
                                            $banyak = $totalBanyak > 0 ? $totalBanyak : 1;
                                            $harga = $totalBanyak > 0 ? ($totalNilaiHeader / $totalBanyak) : $totalNilaiHeader;
                                        } else {
                                            $m3 = $totalM3 > 0 ? $totalM3 : null;
                                            $banyak = $totalBanyak > 0 ? $totalBanyak : null;
                                            $harga = $totalNilaiHeader;
                                        }

                                        JurnalUmum::create([
                                            'tgl' => now()->format('Y-m-d'),
                                            'jurnal' => $nomorFinal,
                                            'no_akun' => $header->no_akun,
                                            'nama_akun' => $header->nama_akun,
                                            'nama' => $record->nama_customer ?? 'Pelanggan',
                                            'keterangan' => $header->keterangan.' (Otomatis Terposting karena Pembatalan)',
                                            'banyak' => $banyak !== null ? round($banyak, 4) : null,
                                            'm3' => $m3 !== null ? round($m3, 4) : null,
                                            'harga' => round($harga, 2),
                                            'hit_kbk' => $hitKbk,
                                            'map' => strtolower($header->map),
                                        ]);
                                    }

                                    $infoNomor = $nomorFinal !== $nomorAsli ? " (Nomor Jurnal disesuaikan menjadi No. {$nomorFinal} karena No. {$nomorAsli} sudah terpakai)" : '';
                                    $pesanNotif = "Jurnal Asli otomatis di-posting ke Jurnal Umum{$infoNomor}, dan ";
                                } else {
                                    $pesanNotif = '';
                                }

                                // 3. Buat jurnal balik otomatis
                                app(JurnalBalikService::class)
                                    ->buatJurnalBalikDariNota($record->no_nota, $userId);

                                $pesanNotif .= 'Jurnal Balik Baru berhasil diterbitkan di Jurnal Pembantu.';
                            }

                            // 4. Update status record penjualan
                            $record->update([
                                'validated_by' => null,
                                'status_transaksi' => 'BELUM DIBAYAR',
                            ]);
                        });
                    } catch (Throwable $e) {
                        Log::error('[ViewPenjualan::batal_validasi] Gagal membatalkan validasi transaksi', [
                            'penjualan_id' => $record->id,
                            'no_nota' => $record->no_nota ?? null,
                            'user_id' => $userId,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);

                        Notification::make()
                            ->title('Gagal Membatalkan Validasi')
                            ->body('Terjadi kesalahan saat memproses pembatalan: '.$e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Batal Validasi Berhasil')
                        ->body($pesanNotif)
                        ->warning()
                        ->send();
                }),

            Action::make('ubah_ppn')
                ->label(fn ($record) => (float) ($record->ppn_persen ?? 0) > 0
                    ? 'PPN: ON (' . (float) $record->ppn_persen . '%)'
                    : 'PPN: OFF')
                ->icon('heroicon-o-receipt-percent')
                ->color(fn ($record) => (float) ($record->ppn_persen ?? 0) > 0 ? 'success' : 'gray')
                ->visible(fn ($record) => $record->status_transaksi !== 'DIBATALKAN')
                ->modalHeading('Ubah Pengaturan PPN')
                ->modalSubmitActionLabel('Simpan')
                ->form(fn ($record) => [
                    Toggle::make('ppn_aktif')
                        ->label('Aktifkan PPN')
                        ->live()
                        ->default((float) ($record->ppn_persen ?? 0) > 0),

                    TextInput::make('ppn_persen')
                        ->label('Persentase PPN (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default((float) ($record->ppn_persen ?? 0) > 0 ? (float) $record->ppn_persen : 11)
                        ->visible(fn ($get) => (bool) $get('ppn_aktif'))
                        ->required(fn ($get) => (bool) $get('ppn_aktif')),
                ])
                ->action(function (array $data, $record) {
                    try {
                        $ppnAktif = (bool) ($data['ppn_aktif'] ?? false);
                        $ppnPersen = $ppnAktif ? (float) ($data['ppn_persen'] ?? 11) : 0.0;

                        DB::transaction(function () use ($record, $ppnPersen) {
                            $record->update(['ppn_persen' => $ppnPersen]);

                            $record->load('details');
                            foreach ($record->details as $detail) {
                                $subtotalBaru = DetailsRelationManager::hitungSubtotal(
                                    $detail->harga_jual,
                                    $detail->qty,
                                    $detail->kubikasi,
                                    $detail->hitung_dari,
                                    $detail->potongan,
                                    $ppnPersen,
                                    $ppnPersen > 0
                                );
                                $detail->update(['subtotal' => $subtotalBaru]);
                            }

                            $totalBaru = SyncPenjualanService::calculateCurrentTotal($record->id);
                            $terkunci = in_array($record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true);
                            $bayar = (float) $record->bayar;
                            $kembalian = $terkunci ? 0.0 : max(0.0, $bayar - $totalBaru);

                            SyncPenjualanService::syncPenjualan($record->id, [
                                'total' => $totalBaru,
                                'bayar' => $bayar,
                                'kembalian' => $kembalian,
                                'keterangan' => $record->keterangan,
                            ], filament()->auth()->id() ?? 1);
                        });

                        Notification::make()
                            ->title($ppnPersen > 0 ? "PPN Diaktifkan ({$ppnPersen}%)" : 'PPN Dinonaktifkan (OFF)')
                            ->success()
                            ->send();

                        return redirect(request()->header('Referer'));
                    } catch (Throwable $e) {
                        Log::error('[ViewPenjualan::ubah_ppn] Gagal mengubah PPN', [
                            'penjualan_id' => $record->id,
                            'error' => $e->getMessage(),
                        ]);

                        Notification::make()
                            ->title('Gagal Mengubah PPN')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('sinkronkan_data')
                ->label('Sinkronkan Data Penjualan')
                ->icon('heroicon-m-arrow-path')
                ->color('warning')
                ->modalWidth('lg')
                ->mountUsing(function ($form, $record) {
                    $totalSaatIni = SyncPenjualanService::calculateCurrentTotal($record->id);
                    $terkunci = in_array($record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true);

                    $form->fill([
                        'total_sebelum' => $record->total,
                        'total_saat_ini' => $totalSaatIni,
                        'bayar' => $record->bayar,
                        // COD/DP: tidak ada kembalian, uang masuk lewat Pelunasan.
                        'kembalian' => $terkunci ? 0 : $record->bayar - $totalSaatIni,
                        'keterangan' => $record->keterangan,
                    ]);
                })
                ->form([
                    TextInput::make('total_sebelum')
                        ->label('Total Sebelum')
                        ->numeric()
                        ->prefix('Rp')
                        ->dehydrated()
                        ->live(onBlur: true)
                        ->disabled(),

                    TextInput::make('total_saat_ini')
                        ->label('Total Saat Ini')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled()
                        ->dehydrated()
                        ->live(onBlur: true),

                    TextInput::make('bayar')
                        ->label('Bayar')
                        ->numeric()
                        ->prefix('Rp')
                        ->required()
                        ->live(onBlur: true)
                        ->dehydrated()
                        // COD/DP: dikunci. Pembayaran dicatat lewat menu Pelunasan.
                        ->disabled(fn (): bool => in_array($this->record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true))
                        ->helperText(fn (): ?string => in_array($this->record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true)
                            ? 'Nota '.$this->record->jenis_transaksi.': nilai bayar tidak bisa diubah di sini. Catat pembayaran lewat menu Pelunasan Penjualan.'
                            : null)
                        ->rules([
                            fn ($get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                // COD/DP tidak divalidasi bayar >= total (memang belum lunas).
                                if (in_array($this->record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true)) {
                                    return;
                                }

                                $totalSaatIni = (float) $get('total_saat_ini');
                                $totalSebelum = (float) $get('total_sebelum');
                                $bayar = (float) $value;

                                if ($totalSebelum < $totalSaatIni && $bayar < $totalSaatIni) {
                                    $fail('Nominal pembayaran kurang. Minimal pembayaran adalah Rp '.number_format($totalSaatIni, 0, ',', '.'));
                                }
                            },
                        ])
                        ->afterStateUpdated(function ($state, $get, $set) {
                            $total_si = (float) $get('total_saat_ini');
                            $bayar = (float) $state;
                            $set('kembalian', $bayar - $total_si);
                        }),

                    TextInput::make('kembalian')
                        ->label('Kembalian')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled()
                        ->dehydrated()
                        ->formatStateUsing(fn ($state) => $state)
                        ->extraInputAttributes(['class' => 'text-xl font-bold text-success-600']),

                    TextInput::make('keterangan')
                        ->label('Keterangan'),
                ])
                ->action(function (array $data, $record) {
                    try {
                        $data['total'] = $data['total_saat_ini'];

                        if (in_array($record->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true)) {
                            // COD/DP: pertahankan bayar yang ada, tanpa kembalian.
                            // (SyncPenjualanService juga punya guard yang sama.)
                            $data['bayar'] = (float) $record->bayar;
                            $data['kembalian'] = 0.0;
                        } else {
                            // FIX: Langsung timpa dengan nilai final dari inputan form
                            // Jangan ditambah (+) dengan $record lama agar tidak dobel
                            $data['bayar'] = (float) ($data['bayar'] ?? 0);
                            $data['kembalian'] = (float) ($data['kembalian'] ?? 0);
                        }

                        $userId = filament()->auth()->id() ?? 1;
                        SyncPenjualanService::syncPenjualan($record->id, $data, $userId);

                        Notification::make()
                            ->title('Data Berhasil Disinkronkan')
                            ->success()
                            ->send();

                        return redirect(request()->header('Referer'));
                    } catch (Throwable $e) {
                        Log::error('[ViewPenjualan::sinkronkan_data] Gagal sinkronisasi data penjualan', [
                            'penjualan_id' => $record->id,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);

                        Notification::make()
                            ->title('Gagal Sinkronisasi')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}