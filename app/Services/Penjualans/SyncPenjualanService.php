<?php

namespace App\Services\Penjualans;

use App\Models\DetailPenjualan;
use App\Models\JurnalPembantuHeader;
use App\Models\JurnalUmum;
use App\Models\Penjualan;
use App\Services\JurnalPenjualanTriplekService;
use App\Services\PostingJurnalPembantuService;
use Illuminate\Support\Facades\DB;

class SyncPenjualanService
{
    /**
     * Jenis transaksi yang uangnya masuk LEWAT menu Pelunasan.
     * Kolom bayar/kembalian untuk jenis ini tidak boleh diubah dari sinkronisasi.
     */
    public const JENIS_BAYAR_TERKUNCI = ['COD', 'DP'];

    /**
     * Kalkulasi total dari detail_penjualans (Return float untuk decimal 15,2)
     * Termasuk PPN dan Ongkir jika ada
     */
    public static function calculateCurrentTotal(int $penjualanId): float
    {
        $penjualan = Penjualan::find($penjualanId);
        $dpp = (float) DetailPenjualan::where('penjualan_id', $penjualanId)
            ->sum('subtotal');

        if (! $penjualan) {
            return $dpp;
        }

        $ppnPersen = (float) ($penjualan->ppn_persen ?? 0);
        $ppnNominal = $ppnPersen > 0 ? round($dpp * ($ppnPersen / 100), 2) : (float) ($penjualan->ppn_nominal ?? 0);
        $ongkir = (float) ($penjualan->ongkir ?? 0);

        return round($dpp + $ppnNominal + $ongkir, 2);
    }

    /**
     * Kalkulasi kembalian awal saat modal dibuka
     */
    public static function calculateKembalian(int $penjualanId, float $total_kemarin): float
    {
        $total_hari_ini = self::calculateCurrentTotal($penjualanId);

        // Jika harga turun, kembalikan selisihnya ke pelanggan
        if ($total_kemarin > $total_hari_ini) {
            return $total_kemarin - $total_hari_ini;
        }

        return 0;
    }

    /**
     * Proses Sinkronisasi ke Database dan Regenerate Jurnal jika masih Draft
     */
    public static function syncPenjualan(int $penjualanId, array $data, ?int $userId = null): void
    {
        DB::transaction(function () use ($penjualanId, $data, $userId) {
            $penjualan = Penjualan::with('details.barang')->findOrFail($penjualanId);

            // Hitung sub_total riil dari rincian detail_penjualans
            $subTotalBaru = (float) $penjualan->details->sum('subtotal');

            // Hitung ulang PPN nominal jika ada persentase PPN
            $ppnPersen = (float) ($penjualan->ppn_persen ?? 0);
            $ppnNominalBaru = $ppnPersen > 0 ? round($subTotalBaru * ($ppnPersen / 100), 2) : 0.0;

            // GUARD: untuk COD/DP, nilai bayar TIDAK boleh ditimpa dari sinkronisasi.
            // Uang yang diterima hanya boleh bertambah lewat menu Pelunasan
            // (yang sekaligus membuat jurnal pelunasannya). Kalau tidak, nota
            // tampak "LUNAS" padahal tidak ada jurnal kas/piutang yang menutup.
            if (in_array($penjualan->jenis_transaksi, self::JENIS_BAYAR_TERKUNCI, true)) {
                $bayarBaru = (float) $penjualan->bayar;
                $kembalianBaru = 0.0;
            } else {
                $bayarBaru = $data['bayar'];
                $kembalianBaru = $data['kembalian'];
            }

            $totalBaru = round($subTotalBaru + $ppnNominalBaru + (float) ($penjualan->ongkir ?? 0), 2);

            $penjualan->update([
                'sub_total' => $subTotalBaru,
                'ppn_nominal' => $ppnNominalBaru,
                'total' => $totalBaru,
                'bayar' => $bayarBaru,
                'kembalian' => $kembalianBaru,
                // 'metode_pembayaran' => strtoupper($data['metode_bayar']),
                'keterangan_pembayaran' => $data['keterangan'] ?? $penjualan->keterangan_pembayaran,
            ]);

            // Jika transaksi sudah pernah divalidasi dan memiliki Jurnal Pembantu (DRAFT maupun DIPOSTING):
            // Regenerate jurnal pembantu agar mencerminkan rincian barang, harga, dan total terbaru.
            // Jika sebelumnya sudah DIPOSTING, hapus JurnalUmum lama lalu posting ulang otomatis.
            $headers = JurnalPembantuHeader::where('no_dokumen', $penjualan->no_nota)
                ->where('adalah_jurnal_balik', false)
                ->where('modul_asal', 'penjualan_triplek')
                ->whereIn('status', [JurnalPembantuHeader::STATUS_DRAFT, JurnalPembantuHeader::STATUS_DIPOSTING])
                ->get();

            if ($headers->isNotEmpty()) {
                // Simpan nomor jurnal lama agar nomornya tidak melonjak/berubah
                $nomorJurnalLama = (int) $headers->first()->jurnal;
                $sudahDiposting = $headers->contains('status', JurnalPembantuHeader::STATUS_DIPOSTING);

                // Hapus item dan header lama
                foreach ($headers as $h) {
                    $h->items()->delete();
                    $h->delete();
                }

                if ($sudahDiposting && $nomorJurnalLama > 0) {
                    JurnalUmum::where('jurnal', $nomorJurnalLama)->delete();
                }

                // Terbitkan ulang jurnal pembantu dengan nomor jurnal yang sama
                $effectiveUserId = $userId ?? $penjualan->validated_by ?? auth()->id() ?? 1;
                $penjualan->refresh();
                $penjualan->loadMissing(['details.barang.subAnakAkun', 'rekeningPerusahaan.subAnakAkun']);

                app(JurnalPenjualanTriplekService::class)->buatJurnalPenjualan($penjualan, $effectiveUserId, $nomorJurnalLama);

                if ($sudahDiposting && $nomorJurnalLama > 0) {
                    app(PostingJurnalPembantuService::class)->postingByNomorJurnal($nomorJurnalLama, $effectiveUserId);
                }
            }
        });
    }
}