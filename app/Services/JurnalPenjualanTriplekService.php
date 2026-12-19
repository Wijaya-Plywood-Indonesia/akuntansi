<?php

namespace App\Services;

use App\Models\Penjualan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Jurnal Penjualan Triplek & Turunannya - berbasis template Buku Kitab.
 *
 *   - COD          : bayar = 0 -> Piutang PENUH + akui penjualan + stok keluar SEKARANG.
 *   - DP           : Piutang PENUH + akui penjualan + stok keluar SEKARANG, plus
 *                    pasangan Kas(D)/Uang Muka(K) untuk nominal yang sudah diterima.
 *   - BAYAR_DIMUKA : Kas masuk penuh + akui penjualan penuh sekaligus.
 *
 * Baris bernilai 0 di-skip oleh engine (BukuKitabJurnalService), sehingga split
 * Tunai+Transfer tidak menduplikasi baris Piutang/HPP/Penjualan/Persediaan/Hutang Gaji
 * (lihat postingSplitKas: semua context di-nol-kan di leg kedua kecuali nominal_kas).
 */
class JurnalPenjualanTriplekService
{
    private const HUTANG_GAJI_TETAP = 300000.0;

    /**
     * Keterangan baris jurnal penjualan dibuat RINGKAS (tanpa "| Nota: ..." karena
     * No. Dokumen sudah punya kolom sendiri). Baris kas/uang muka (nominal_kas,
     * dp_penjualan) ikut diringkas; ArusKasPerAkunService sudah disesuaikan
     * supaya tetap membaca catatan user dari "(...)" di ujung keterangan.
     */
    private const VARIABEL_KET_RINGKAS = [
        'piutang_usaha',
        'hpp',
        'ppn_keluaran',
        'nilai_penjualan',
        'persediaan_barang_jadi',
        'hutang_gaji',
        'nominal_kas',
        'dp_penjualan',
        'pendapatan_lainnya',
    ];

    /** Keterangan baris HPP dikosongkan. */
    private const VARIABEL_KET_KOSONG = ['hpp'];

    private const KODE_PERSEDIAAN_FALLBACK = '1404.0';

    /**
     * Key context yang tetap dibuat di Jurnal Pembantu Header walau nilainya 0
     * (mis. harga_beli barang belum diisi). Di postingSplitKas hanya diteruskan
     * ke leg PERTAMA supaya split Tunai+Transfer tidak menduplikasi baris.
     */
    private const BARIS_TAMPIL_MESKI_NOL = ['persediaan_barang_jadi', 'hpp', 'nilai_penjualan'];

    private function tambahKeteranganNota(string $default, Penjualan $penjualan): string
    {
        return filled($penjualan->keterangan)
            ? "{$default} - {$penjualan->keterangan}"
            : $default;
    }

    private function tambahKeteranganBayar(string $default, Penjualan $penjualan): string
    {
        return filled($penjualan->keterangan_pembayaran)
            ? "{$default} - {$penjualan->keterangan_pembayaran}"
            : $default;
    }

    public function __construct(
        private readonly BukuKitabJurnalService $engine,
    ) {}

    public function buatJurnalPenjualan(Penjualan $penjualan, int $userId, ?int $noJurnalOverride = null): void
    {
        $penjualan->loadMissing(['details.barang.subAnakAkun', 'rekeningPerusahaan.subAnakAkun']);

        $totalBayar = $this->totalBayar($penjualan);
        $data = $this->siapkanDataBarang($penjualan);

        DB::transaction(function () use ($penjualan, $userId, $totalBayar, $data, $noJurnalOverride) {
            $noJurnal = $noJurnalOverride ?: NomorJurnalService::nextJurnal();

            if ($penjualan->jenis_transaksi === 'DP') {
                $this->postingSplitKas(
                    prefix: 'penjualan_dp_diterima',
                    penjualan: $penjualan,
                    userId: $userId,
                    noJurnal: $noJurnal,
                    contextFull: [
                        'piutang_usaha' => $data['total_piutang'],
                        'dp_penjualan' => $totalBayar,
                        'hpp' => $data['hpp'],
                        'ppn_keluaran' => $data['ppn_nominal'],
                        'nilai_penjualan' => $data['sub_total_dari_detail'],
                        'pendapatan_lainnya' => $data['ongkir'],
                        'persediaan_barang_jadi' => $data['nilai_pokok_barang'],
                        'hutang_gaji' => $data['hutang_gaji'],
                    ],
                    keteranganDefault: $this->tambahKeteranganBayar(
                        $this->tambahKeteranganNota('Penerimaan DP - Penjualan Diakui Penuh', $penjualan),
                        $penjualan,
                    ),
                    itemBreakdown: [
                        'persediaan_barang_jadi' => $data['breakdown_persediaan'],
                        'hpp' => $data['breakdown_hpp'],
                        'nilai_penjualan' => $data['breakdown_penjualan'],
                    ],
                    splitHeaderPerBarang: ['persediaan_barang_jadi', 'hpp', 'nilai_penjualan'],
                    tampilkanMeskiNol: self::BARIS_TAMPIL_MESKI_NOL,
                );

                return;
            }

            if ($penjualan->jenis_transaksi === 'BAYAR_DIMUKA') {
                if ($totalBayar > 0) {
                    $this->postingSplitKas(
                        prefix: 'penjualan_bayar_dimuka_diterima',
                        penjualan: $penjualan,
                        userId: $userId,
                        noJurnal: $noJurnal,
                        contextFull: ['dp_penjualan' => $totalBayar],
                        keteranganDefault: $this->tambahKeteranganBayar('Penerimaan Bayar Dimuka', $penjualan),
                    );
                }

                $this->engine->buatJurnalDariKitab(
                    kodeKitab: 'penjualan_bayar_dimuka_dikirim',
                    context: [
                        'dp_penjualan' => $totalBayar,
                        'hpp' => $data['hpp'],
                        'ppn_keluaran' => $data['ppn_nominal'],
                        'nilai_penjualan' => $data['sub_total_dari_detail'],
                        'pendapatan_lainnya' => $data['ongkir'],
                        'persediaan_barang_jadi' => $data['nilai_pokok_barang'],
                        'hutang_gaji' => $data['hutang_gaji'],
                    ],
                    noDokumen: $penjualan->no_nota,
                    tglTransaksi: $penjualan->tanggal,
                    modulAsal: 'penjualan_triplek',
                    jenisTransaksi: 'bk',
                    userId: $userId,
                    jenisPihak: 'pelanggan',
                    namaPihak: $penjualan->nama_customer ?: 'Pelanggan',
                    pihakId: $penjualan->pembeli_id,
                    keteranganDefault: $this->tambahKeteranganNota('Pengiriman Barang (Bayar Dimuka)', $penjualan),
                    itemBreakdown: [
                        'persediaan_barang_jadi' => $data['breakdown_persediaan'],
                        'hpp' => $data['breakdown_hpp'],
                        'nilai_penjualan' => $data['breakdown_penjualan'],
                    ],
                    splitHeaderPerBarang: ['persediaan_barang_jadi', 'hpp', 'nilai_penjualan'],
                    noJurnalOverride: $noJurnal,
                    variabelKeteranganRingkas: self::VARIABEL_KET_RINGKAS,
                    variabelKeteranganKosong: self::VARIABEL_KET_KOSONG,
                    tampilkanMeskiNol: self::BARIS_TAMPIL_MESKI_NOL,
                );

                return;
            }

            // -- COD: bayar = 0, langsung Piutang PENUH + akui penjualan --
            $isBarangLain = $penjualan->details->isNotEmpty()
                && $penjualan->details->every(fn ($d) => $d->kategori_barang === 'custom');

            if ($isBarangLain) {
                $namaBarangList = $penjualan->details->pluck('nama_barang')->filter()->implode(', ');
                $ketPenjualan = $this->tambahKeteranganNota(
                    $namaBarangList !== '' ? 'Penjualan ' . $namaBarangList : 'Penjualan Lain-lain',
                    $penjualan
                );

                $kodeKitab = $data['ppn_nominal'] > 0 ? 'penjualan_triplek_ppn' : 'penjualan_triplek_non_ppn';

                $this->engine->buatJurnalDariKitab(
                    kodeKitab: $kodeKitab,
                    context: [
                        'piutang_usaha' => $data['total_piutang'],
                        'pendapatan_lainnya' => $data['sub_total_dari_detail'],
                        'ppn_keluaran' => $data['ppn_nominal'],
                        'hpp' => 0,
                        'nilai_penjualan' => 0,
                        'persediaan_barang_jadi' => 0,
                        'hutang_gaji' => 0,
                    ],
                    noDokumen: $penjualan->no_nota,
                    tglTransaksi: $penjualan->tanggal,
                    modulAsal: 'penjualan_triplek',
                    jenisTransaksi: 'bk',
                    userId: $userId,
                    jenisPihak: 'pelanggan',
                    namaPihak: $penjualan->nama_customer ?: 'Pelanggan',
                    pihakId: $penjualan->pembeli_id,
                    keteranganDefault: $ketPenjualan,
                    noJurnalOverride: $noJurnal,
                    variabelKeteranganRingkas: self::VARIABEL_KET_RINGKAS,
                    variabelKeteranganKosong: self::VARIABEL_KET_KOSONG,
                    tampilkanMeskiNol: [],
                );

                \App\Models\JurnalPembantuHeader::where('jurnal', $noJurnal)
                    ->where('no_akun', '4199.0')
                    ->update(['keterangan' => $ketPenjualan]);

                if ($data['ongkir'] > 0) {
                    $templateRow = \App\Models\JurnalPembantuHeader::where('jurnal', $noJurnal)
                        ->where('no_akun', '4199.0')
                        ->first();

                    if ($templateRow) {
                        $ongkirRow = $templateRow->replicate();
                        $ongkirRow->no_jurnal_pembantu = \App\Services\NomorJurnalService::nextNoJP();
                        $ongkirRow->total_nilai = $data['ongkir'];
                        $ongkirRow->keterangan = $this->tambahKeteranganNota('Ongkir', $penjualan);
                        $ongkirRow->save();
                    }
                }

                return;
            }

            $kodeKitab = $data['ppn_nominal'] > 0 ? 'penjualan_triplek_ppn' : 'penjualan_triplek_non_ppn';

            $this->engine->buatJurnalDariKitab(
                kodeKitab: $kodeKitab,
                context: [
                    'piutang_usaha' => $data['total_piutang'],
                    'hpp' => $data['hpp'],
                    'ppn_keluaran' => $data['ppn_nominal'],
                    'nilai_penjualan' => $data['sub_total_dari_detail'],
                    'pendapatan_lainnya' => $data['ongkir'],
                    'persediaan_barang_jadi' => $data['nilai_pokok_barang'],
                    'hutang_gaji' => $data['hutang_gaji'],
                ],
                noDokumen: $penjualan->no_nota,
                tglTransaksi: $penjualan->tanggal,
                modulAsal: 'penjualan_triplek',
                jenisTransaksi: 'bk',
                userId: $userId,
                jenisPihak: 'pelanggan',
                namaPihak: $penjualan->nama_customer ?: 'Pelanggan',
                pihakId: $penjualan->pembeli_id,
                keteranganDefault: $this->tambahKeteranganNota('Penjualan Triplek', $penjualan),
                itemBreakdown: [
                    'persediaan_barang_jadi' => $data['breakdown_persediaan'],
                    'hpp' => $data['breakdown_hpp'],
                    'nilai_penjualan' => $data['breakdown_penjualan'],
                ],
                splitHeaderPerBarang: ['persediaan_barang_jadi', 'hpp', 'nilai_penjualan'],
                noJurnalOverride: $noJurnal,
                variabelKeteranganRingkas: self::VARIABEL_KET_RINGKAS,
                variabelKeteranganKosong: self::VARIABEL_KET_KOSONG,
                tampilkanMeskiNol: array_merge(self::BARIS_TAMPIL_MESKI_NOL, ['piutang_usaha']),
            );
        });
    }

    /**
     * TAHAP PELUNASAN DP (belum dipanggil dari UI). 3 baris: Kas D, Uang Muka D, Piutang K.
     */
    public function buatJurnalPelunasanDp(Penjualan $penjualan, float $nominalDibayarSekarang, int $userId): void
    {
        $penjualan->loadMissing('rekeningPerusahaan.subAnakAkun');

        $dpSudahDiterima = $this->totalBayar($penjualan);

        DB::transaction(function () use ($penjualan, $nominalDibayarSekarang, $dpSudahDiterima, $userId) {
            $noJurnal = NomorJurnalService::nextJurnal();

            $this->postingSplitKas(
                prefix: 'penjualan_dp_pelunasan',
                penjualan: $penjualan,
                userId: $userId,
                noJurnal: $noJurnal,
                contextFull: [
                    'dp_penjualan' => $dpSudahDiterima,
                    'piutang_usaha' => (float) $penjualan->total,
                ],
                keteranganDefault: $this->tambahKeteranganBayar('Pelunasan Sisa Piutang DP', $penjualan),
                nominalKasOverride: $nominalDibayarSekarang,
            );
        });
    }

    /* =====================================================================
     * INTERNAL
     * ===================================================================== */

    private function siapkanDataBarang(Penjualan $penjualan): array
    {
        $breakdownPersediaan = [];
        $breakdownHpp = [];
        $breakdownPenjualan = [];
        $nilaiPokokBarang = 0.0;

        foreach ($penjualan->details as $detail) {
            $qty = (float) $detail->qty;
            $subtotalDetail = (float) $detail->subtotal;
            $hargaJualSatuan = (float) ($detail->harga_jual ?? 0);

            $kubikasi = (float) ($detail->kubikasi ?? 0);
            $hitungM3 = ($detail->hitung_dari ?? 'qty') === 'm3' && $kubikasi > 0;
            $pengali = $hitungM3 ? $kubikasi : $qty;

            if ($hitungM3) {
                $infoM3 = ['m3' => $kubikasi, 'hit_kbk' => 'm'];
            } elseif ($kubikasi > 0) {
                $infoM3 = ['m3' => $kubikasi];
            } else {
                $infoM3 = [];
            }

            // MM / keterangan ukuran (teks bebas, mis. "18" atau "4 dim") -> kolom mm Jurnal Umum.
            // Hanya dipakai di baris PERSEDIAAN (per barang), tidak di HPP / Pendapatan.
            $infoMm = filled($detail->mm ?? null) ? ['mm' => trim((string) $detail->mm)] : [];

            // Barang harga 0 (sampel/bonus/promo) -> HPP/persediaan 0.
            $isHargaNol = ($hargaJualSatuan <= 0 || $subtotalDetail <= 0);
            $hargaBeli = $isHargaNol ? 0.0 : (float) ($detail->barang->harga_beli ?? 0);
            $nominalHpp = $pengali * $hargaBeli;

            // Peringatan: barang dijual tapi harga_beli master kosong/0.
            if (! $isHargaNol && $hargaBeli <= 0) {
                Log::warning("[JurnalPenjualanTriplek] Barang '{$detail->nama_barang}' harga_beli = 0/kosong di master. Persediaan & HPP barang bernilai 0.");
            }

            $nilaiPokokBarang += $nominalHpp;

            $kodeAkun = $detail->barang?->subAnakAkun?->kode_sub_anak_akun;
            $namaAkun = $detail->barang?->subAnakAkun?->nama_sub_anak_akun;

            if (! $kodeAkun) {
                Log::warning("[JurnalPenjualanTriplek] Barang '{$detail->nama_barang}' belum di-set akun persediaannya. Menggunakan fallback '".self::KODE_PERSEDIAAN_FALLBACK."'.");
                $kodeAkun = self::KODE_PERSEDIAAN_FALLBACK;
                $namaAkun = '[!] Akun persediaan belum di-set: '.$detail->nama_barang;
            }

            $namaBarangMaster = $detail->barang?->nama_barang ?: $detail->nama_barang;

            $breakdownPersediaan[] = [
                'no_akun' => $kodeAkun,
                'nama_akun' => $namaAkun,
                'id_barang' => $detail->barang_id,
                'nama_barang' => $namaBarangMaster,
                'banyak' => $qty,
                'harga' => $hargaBeli,
                'keterangan' => $namaBarangMaster,
            ] + $infoM3 + $infoMm;

            $kodeAkunHpp = $detail->barang?->akunHpp?->kode_sub_anak_akun;
            $namaAkunHpp = $detail->barang?->akunHpp?->nama_sub_anak_akun;

            $breakdownHpp[] = [
                'no_akun' => $kodeAkunHpp,
                'nama_akun' => $namaAkunHpp,
                'nama_barang' => $namaBarangMaster,
                'banyak' => $qty,
                'harga' => $hargaBeli,
                'keterangan' => '',
            ] + $infoM3;

            $kodeAkunPendapatan = $detail->barang?->akunPendapatan?->kode_sub_anak_akun;
            $namaAkunPendapatan = $detail->barang?->akunPendapatan?->nama_sub_anak_akun;

            $hargaJualBersih = $pengali > 0 ? round($subtotalDetail / $pengali, 6) : 0;
            $nominalAktual = $pengali > 0 ? round($pengali * $hargaJualBersih, 2) : round($subtotalDetail, 2);

            $breakdownPenjualan[] = [
                'no_akun' => $kodeAkunPendapatan,
                'nama_akun' => $namaAkunPendapatan,
                'nama_barang' => $namaBarangMaster,
                'banyak' => $qty,
                'harga' => $hargaJualBersih,
                'nominal' => $nominalAktual,
                'keterangan' => $namaBarangMaster,
            ] + $infoM3;
        }

        $hutangGaji = self::HUTANG_GAJI_TETAP;

        $breakdownHpp[] = [
            'nama_barang' => null,
            'banyak' => 1,
            'harga' => $hutangGaji,
            'keterangan' => 'Alokasi Hutang Gaji',
        ];

        // Hitung sub_total dari sum exact item (DPP akurat, bukan kolom sub_total yg bisa dibulatkan ERP)
        $subTotalDariDetail = round(array_sum(array_column($breakdownPenjualan, 'nominal')), 2);

        // PPN Keluaran: jika piutang bulat (mis. 133.000.000), selisih pembulatan sen diserap ke PPN
        // agar: Piutang (133.000.000,00) = Penjualan (119.819.819,82) + PPN (13.180.180,18) + Ongkir
        $totalPenjualan = (float) ($penjualan->total ?? 0);
        $ongkir = round((float) ($penjualan->ongkir ?? 0), 2);
        $ppnNominal = round((float) $penjualan->ppn_nominal, 2);

        if ($totalPenjualan > 0 && $ppnNominal > 0) {
            $ppnNominal = round($totalPenjualan - $subTotalDariDetail - $ongkir, 2);
        }

        $totalPiutang = $totalPenjualan > 0
            ? round($totalPenjualan, 2)
            : round($subTotalDariDetail + $ppnNominal + $ongkir, 2);

        // Balance guard: serap sisa selisih pembulatan (<= Rp 1,00) agar Debit == Kredit 100%
        $selisih = round($totalPiutang - ($subTotalDariDetail + $ppnNominal + $ongkir), 2);
        if (abs($selisih) > 0 && abs($selisih) <= 1.00) {
            if ($ppnNominal > 0) {
                $ppnNominal = round($ppnNominal + $selisih, 2);
            } elseif (! empty($breakdownPenjualan)) {
                $maxIdx = array_keys(
                    $breakdownPenjualan,
                    max(array_column($breakdownPenjualan, 'nominal'))
                )[0] ?? 0;

                // Cari index dengan nominal terbesar secara eksplisit
                $maxVal = -1;
                foreach ($breakdownPenjualan as $idx => $item) {
                    if (($item['nominal'] ?? 0) > $maxVal) {
                        $maxVal = $item['nominal'];
                        $maxIdx = $idx;
                    }
                }

                $breakdownPenjualan[$maxIdx]['nominal'] = round($breakdownPenjualan[$maxIdx]['nominal'] + $selisih, 2);
                $subTotalDariDetail = round(array_sum(array_column($breakdownPenjualan, 'nominal')), 2);
            }
        }

        return [
            'breakdown_persediaan' => $breakdownPersediaan,
            'breakdown_hpp' => $breakdownHpp,
            'breakdown_penjualan' => $breakdownPenjualan,
            'nilai_pokok_barang' => $nilaiPokokBarang,
            'hutang_gaji' => $hutangGaji,
            'hpp' => $nilaiPokokBarang + $hutangGaji,
            'ppn_nominal' => $ppnNominal,
            'ongkir' => $ongkir,
            'sub_total_dari_detail' => $subTotalDariDetail,
            'total_piutang' => $totalPiutang,
        ];
    }

    private function totalBayar(Penjualan $penjualan): float
    {
        return $penjualan->metode_pembayaran === 'TUNAI & TRANSFER'
            ? (float) $penjualan->bayar_tunai + (float) $penjualan->bayar_transfer
            : (float) $penjualan->bayar;
    }

    /**
     * Posting kas yang bisa pecah ke Tunai + Transfer. Semua key $contextFull
     * di-nol-kan di leg KEDUA dst supaya baris tidak terduplikasi.
     *
     * @param  float|null  $nominalKasOverride  Kalau diisi, dipakai sebagai total kas
     *                                          yang mau dipecah (dipakai buatJurnalPelunasanDp()).
     */
    private function postingSplitKas(
        string $prefix,
        Penjualan $penjualan,
        int $userId,
        int $noJurnal,
        array $contextFull,
        string $keteranganDefault,
        array $itemBreakdown = [],
        array $splitHeaderPerBarang = [],
        ?float $nominalKasOverride = null,
        array $tampilkanMeskiNol = [],
    ): void {
        $legs = $this->resolveKakiKas($penjualan, $prefix, $nominalKasOverride);
        $sudahAdaLeg = false;

        foreach ($legs as [$kodeKitab, $nominalKas]) {
            if ($nominalKas <= 0 && count($legs) > 1) {
                continue;
            }

            $context = $sudahAdaLeg
                ? array_fill_keys(array_keys($contextFull), 0)
                : $contextFull;
            $context['nominal_kas'] = $nominalKas;

            $this->engine->buatJurnalDariKitab(
                kodeKitab: $kodeKitab,
                context: $context,
                noDokumen: $penjualan->no_nota,
                tglTransaksi: $penjualan->tanggal,
                modulAsal: 'penjualan_triplek',
                jenisTransaksi: 'bk',
                userId: $userId,
                jenisPihak: 'pelanggan',
                namaPihak: $penjualan->nama_customer ?: 'Pelanggan',
                pihakId: $penjualan->pembeli_id,
                keteranganDefault: $keteranganDefault,
                itemBreakdown: $itemBreakdown,
                splitHeaderPerBarang: $splitHeaderPerBarang,
                noJurnalOverride: $noJurnal,
                variabelKeteranganRingkas: self::VARIABEL_KET_RINGKAS,
                variabelKeteranganKosong: self::VARIABEL_KET_KOSONG,
                catatanPerVariabel: [
                    'nominal_kas' => trim((string) ($penjualan->keterangan_pembayaran ?? '')),
                ],
                tampilkanMeskiNol: $sudahAdaLeg ? [] : $tampilkanMeskiNol,
            );

            $sudahAdaLeg = true;
        }

        if (! $sudahAdaLeg) {
            throw new \RuntimeException(
                "Tidak ada kas yang diterima untuk transaksi {$penjualan->no_nota} - cek input pembayaran."
            );
        }
    }

    /** @return array<int, array{0: string, 1: float}> */
    private function resolveKakiKas(Penjualan $penjualan, string $prefix, ?float $nominalKasOverride = null): array
    {
        if ($nominalKasOverride !== null) {
            return match ($penjualan->metode_pembayaran) {
                'TRANSFER' => [[$prefix.'_'.$this->slugBank($penjualan), $nominalKasOverride]],
                default => [[$prefix.'_tunai', $nominalKasOverride]],
            };
        }

        return match ($penjualan->metode_pembayaran) {
            'TUNAI & TRANSFER' => [
                [$prefix.'_tunai', (float) $penjualan->bayar_tunai],
                [$prefix.'_'.$this->slugBank($penjualan), (float) $penjualan->bayar_transfer],
            ],
            'TRANSFER' => [
                [$prefix.'_'.$this->slugBank($penjualan), $this->totalBayar($penjualan)],
            ],
            default => [
                [$prefix.'_tunai', $this->totalBayar($penjualan)],
            ],
        };
    }

    private function slugBank(Penjualan $penjualan): string
    {
        $namaAkun = $penjualan->rekeningPerusahaan?->nama_akun
            ?? $penjualan->rekeningPerusahaan?->subAnakAkun?->nama_sub_anak_akun;

        if (blank($namaAkun)) {
            throw new \RuntimeException(
                "Rekening bank untuk transaksi {$penjualan->no_nota} tidak ditemukan - ".
                'tidak bisa menentukan kode Buku Kitab yang sesuai.'
            );
        }

        return strtolower(str_replace(' ', '_', trim($namaAkun)));
    }
}