<?php

namespace App\Support;

/**
 * Nama & keterangan yang dirapikan untuk TAMPILAN (Buku Besar), aturannya sama dengan
 * Jurnal Umum / ekspor Excel. Data di database tidak diubah.
 *
 *   Kayu masuk (MASUK/...)        -> Nama = supplier,      Keterangan = "Seri 583 - Lahan F" (lahan bila ada)
 *   Produksi (REP/ROT/DRY/...)    -> Nama = label proses,  Keterangan = deskripsi barang
 *   Lainnya                       -> Nama apa adanya,      Keterangan tanpa awalan "Metode bayar ERP: ..."
 */
class TampilanJurnal
{
    /**
     * Lahan kayu masuk tidak tersimpan di Jurnal Umum; adanya di keterangan ITEM jurnal pembantu
     * (mis. "F", "AB"). Dicocokkan lewat (no. jurnal, no. akun, nilai), lalu ditempel ke
     * tiap baris sebagai $trx->lahan_masuk. Dipanggil sekali per daftar transaksi (tanpa N+1).
     *
     * @param  \Illuminate\Support\Collection  $trxs  koleksi baris Jurnal Umum (urut tgl, jurnal, id)
     */
    public static function lengkapiLahan($trxs)
    {
        $jurnalMasuk = $trxs
            ->filter(fn ($t) => JurnalMasukFormatter::isMasuk($t->no_dokumen ?? null)
                && str_starts_with((string) $t->no_akun, '1402'))
            ->pluck('jurnal')->unique()->values();

        if ($jurnalMasuk->isEmpty()) {
            return $trxs;
        }

        $pool = [];
        \App\Models\JurnalPembantuHeader::query()
            ->where('modul_asal', 'pembelian_kayu')
            ->where('no_akun', 'like', '1402%')
            ->whereIn('jurnal', $jurnalMasuk)
            ->with('items:id,jurnal_pembantu_header_id,keterangan')
            ->orderBy('id')
            ->get(['id', 'jurnal', 'no_akun', 'total_nilai'])
            ->each(function ($h) use (&$pool) {
                $pool[$h->jurnal.'|'.$h->no_akun][] = [
                    'nilai' => (float) $h->total_nilai,
                    'lahan' => $h->items->pluck('keterangan')
                        ->map(fn ($v) => trim((string) $v))->filter()->unique()->implode(', '),
                ];
            });

        foreach ($trxs as $t) {
            if (! JurnalMasukFormatter::isMasuk($t->no_dokumen ?? null) || ! str_starts_with((string) $t->no_akun, '1402')) {
                continue;
            }

            $nilai = match (strtolower((string) ($t->hit_kbk ?? ''))) {
                'b' => (float) ($t->banyak ?? 0) * (float) ($t->harga ?? 0),
                'm' => (float) ($t->m3 ?? 0) * (float) ($t->harga ?? 0),
                default => (float) ($t->harga ?? 0),
            };

            $kunci = $t->jurnal.'|'.$t->no_akun;
            foreach ($pool[$kunci] ?? [] as $i => $cand) {
                if (abs($cand['nilai'] - $nilai) < 1) {
                    $t->lahan_masuk = $cand['lahan'] ?: null;
                    array_splice($pool[$kunci], $i, 1);
                    break;
                }
            }
        }

        return $trxs;
    }

    /**
     * @param  object  $trx  baris Jurnal Umum (butuh: no_dokumen, nama, keterangan, no_akun, nama_akun; lahan_masuk bila sudah diisi lengkapiLahan())
     * @return array{0: ?string, 1: ?string} [nama, keterangan]
     */
    public static function namaKeterangan(object $trx): array
    {
        $masuk = JurnalMasukFormatter::parse($trx->no_dokumen ?? null, $trx->nama ?? null, $trx->keterangan ?? null);
        if ($masuk !== null) {
            $ket = 'Seri '.$masuk['no'];
            $lahan = ! empty($masuk['lahan']) ? $masuk['lahan'] : ($trx->lahan_masuk ?? null);
            if (! empty($lahan)) {
                $ket .= ' - Lahan '.$lahan;
            }

            return [$masuk['nama'] ?? ($trx->nama ?? null), $ket];
        }

        $produksi = JurnalProduksiFormatter::parse(
            $trx->no_dokumen ?? null, $trx->nama ?? null, $trx->keterangan ?? null,
            $trx->no_akun ?? null, $trx->nama_akun ?? null
        );
        if ($produksi !== null) {
            return [$produksi['nama'], $produksi['keterangan']];
        }

        return [$trx->nama ?? null, KeteranganOtomatis::bersihkan($trx->keterangan ?? null)];
    }
}
