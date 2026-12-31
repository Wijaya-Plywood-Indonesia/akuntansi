<?php

namespace App\Services;

use App\Models\Penjualan;
use App\Models\RekeningPerusahaan;
use App\Models\SubAnakAkun;
use Carbon\Carbon;

/**
 * Rekap penjualan tervalidasi untuk satu rentang tanggal: daftar nota + ringkasan
 * uang yang sudah diterima per kas/bank.
 *
 * Metode & Bank dibaca dari pembayaran yang BENAR-BENAR terjadi (bayar_tunai / bayar_transfer,
 * termasuk hasil pelunasan), bukan dari metode saat nota dibuat:
 *  - ada bayar_tunai    -> Kas Utama
 *  - ada bayar_transfer -> akun jurnal rekening nota (mis. "Bank 99")
 * Nota yang belum ada pembayarannya (piutang) dikosongkan Metode & Banknya.
 * Nota DIBATALKAN tidak dihitung.
 */
class RekapPenjualanHarianService
{
    public function hitung(Carbon $start, Carbon $end): array
    {
        $akunPerRekening = RekeningPerusahaan::with('subAnakAkun')->get()
            ->mapWithKeys(fn ($r) => [trim((string) $r->no_rekening) => $r->namaAkun()])
            ->filter()->all();
        $kasUtama = SubAnakAkun::where('kode_sub_anak_akun', '1101.1')->value('nama_sub_anak_akun') ?: 'Kas Utama';

        $notas = Penjualan::query()
            ->scopes(['aktif'])
            ->whereNotNull('validated_by')
            ->whereDate('tanggal', '>=', $start->format('Y-m-d'))
            ->whereDate('tanggal', '<=', $end->format('Y-m-d'))
            ->with(['details'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $diterima = [];
        $totalPenjualan = 0.0;
        $totalPiutang = 0.0;
        $jumlahPiutang = 0;
        $baris = [];

        foreach ($notas as $p) {
            $total = (float) $p->total;
            $totalPenjualan += $total;

            // Kembalian negatif (data nota yang keliru) dianggap 0 supaya uang diterima tidak terhitung dua kali.
            $tunai = max(0.0, (float) $p->bayar_tunai - max(0.0, (float) $p->kembalian));
            $transfer = (float) $p->bayar_transfer;

            $rek = trim((string) $p->no_rekening);
            $akunBank = $rek !== '' ? ($akunPerRekening[$rek] ?? ($p->bank ?: 'Bank')) : 'Bank';

            $metode = [];
            $bank = [];
            if ($tunai > 0) {
                $metode[] = 'TUNAI';
                $bank[] = $kasUtama;
                $diterima[$kasUtama] = ($diterima[$kasUtama] ?? 0) + $tunai;
            }
            if ($transfer > 0) {
                $metode[] = 'TRANSFER';
                $bank[] = $akunBank;
                $diterima[$akunBank] = ($diterima[$akunBank] ?? 0) + $transfer;
            }

            if (strtoupper((string) $p->status_transaksi) === 'PIUTANG') {
                $totalPiutang += max(0.0, $total - $tunai - $transfer);
                $jumlahPiutang++;
            }

            $baris[] = [
                'nota' => $p->no_nota,
                'tgl' => $p->tanggal?->format('Y-m-d'),
                'status' => strtoupper((string) $p->status_transaksi) ?: '-',
                'pelanggan' => $p->nama_customer,
                'metode' => implode(' & ', $metode),
                'bank' => implode(' + ', $bank),
                'total' => $total,
                'items' => $p->details->map(fn ($d) => [
                    'barang' => $d->nama_barang,
                    'qty' => (float) $d->qty,
                    'satuan' => $d->satuan,
                    'harga' => (float) $d->harga_jual,
                    'subtotal' => (float) $d->subtotal,
                ])->all(),
            ];
        }

        // Kas Utama dulu, lalu bank urut nama
        uksort($diterima, function ($a, $b) use ($kasUtama) {
            if ($a === $kasUtama) {
                return -1;
            }
            if ($b === $kasUtama) {
                return 1;
            }

            return strcmp($a, $b);
        });

        return [
            'baris' => $baris,
            'diterima' => $diterima,
            'kas' => $diterima[$kasUtama] ?? 0.0,
            'kas_nama' => $kasUtama,
            'total_lunas' => array_sum($diterima),
            'total_piutang' => $totalPiutang,
            'jumlah_piutang' => $jumlahPiutang,
            'total_penjualan' => $totalPenjualan,
        ];
    }
}
