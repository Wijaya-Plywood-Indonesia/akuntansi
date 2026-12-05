<?php

namespace App\Services;

use App\Models\Penjualan;
use App\Models\RekeningPerusahaan;
use App\Models\SubAnakAkun;
use Carbon\Carbon;

/**
 * Rekap penjualan tervalidasi untuk SATU hari: daftar nota + ringkasan
 * uang yang diterima per kas/bank dan piutang (belum diterima).
 *
 * - LUNAS   : uang masuk ke akun sesuai rekening / tunai (Kas Utama).
 *             Bayar campur dipisah: bayar_tunai -> Kas Utama, bayar_transfer -> akun rekening.
 * - PIUTANG : belum ada uang masuk, dihitung sebagai piutang.
 * - DIBATALKAN : tidak dihitung.
 */
class RekapPenjualanHarianService
{
    public function hitungHari(Carbon $tgl): array
    {
        $akunPerRekening = RekeningPerusahaan::with('subAnakAkun')->get()
            ->mapWithKeys(fn ($r) => [trim((string) $r->no_rekening) => $r->namaAkun()])
            ->filter()->all();
        $kasUtama = SubAnakAkun::where('kode_sub_anak_akun', '1101.1')->value('nama_sub_anak_akun') ?: 'Kas Utama';

        $notas = Penjualan::query()
            ->scopes(['aktif'])
            ->whereNotNull('validated_by')
            ->whereDate('tanggal', $tgl->format('Y-m-d'))
            ->with(['details', 'user', 'validator'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $diterima = [];
        $totalPenjualan = 0.0;
        $totalPiutang = 0.0;
        $baris = [];

        foreach ($notas as $p) {
            $total = (float) $p->total;
            $status = strtoupper((string) $p->status_transaksi);
            $rek = trim((string) $p->no_rekening);
            $namaRek = $rek !== '' ? ($akunPerRekening[$rek] ?? ($p->bank ?: 'Bank')) : null;
            $metode = strtoupper((string) $p->metode_pembayaran);
            $campur = str_contains($metode, 'TUNAI') && str_contains($metode, 'TRANSFER');

            $totalPenjualan += $total;

            // pembagian uang masuk per akun (hanya jika lunas)
            $bagian = [];
            if ($status === 'PIUTANG') {
                $totalPiutang += $total;
                $akunLabel = $campur ? $kasUtama.' + '.$namaRek : ($namaRek ?: $kasUtama);
            } else {
                if ($campur && $namaRek) {
                    $t = max(0.0, (float) $p->bayar_tunai - (float) $p->kembalian);
                    $bagian[$kasUtama] = $t;
                    $bagian[$namaRek] = (float) $p->bayar_transfer;
                    $akunLabel = $kasUtama.' + '.$namaRek;
                } else {
                    $akun = $namaRek ?: $kasUtama;
                    $bagian[$akun] = $total;
                    $akunLabel = $akun;
                }
                foreach ($bagian as $a => $n) {
                    $diterima[$a] = ($diterima[$a] ?? 0) + $n;
                }
            }

            $baris[] = [
                'nota' => $p->no_nota,
                'status' => $status ?: '-',
                'pelanggan' => $p->nama_customer,
                'alamat' => $p->alamat,
                'metode' => $p->metode_pembayaran,
                'akun' => $akunLabel,
                'rekening' => $p->no_rekening,
                'total' => $total,
                'kasir' => $p->user?->name,
                'validator' => $p->validator?->name,
                'kendaraan' => $p->kendaraan,
                'plat' => $p->plat_kendaraan,
                'sopir' => $p->nama_sopir,
                'keterangan' => $p->keterangan,
                'items' => $p->details->map(fn ($d) => [
                    'barang' => $d->nama_barang,
                    'qty' => (float) $d->qty,
                    'satuan' => $d->satuan,
                    'harga' => (float) $d->harga_jual,
                    'subtotal' => (float) $d->subtotal,
                ])->all(),
            ];
        }

        ksort($diterima);

        return [
            'baris' => $baris,
            'diterima' => $diterima,
            'total_diterima' => array_sum($diterima),
            'total_piutang' => $totalPiutang,
            'total_penjualan' => $totalPenjualan,
        ];
    }
}
