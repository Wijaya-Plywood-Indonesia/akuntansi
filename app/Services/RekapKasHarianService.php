<?php

namespace App\Services;

use App\Models\JurnalUmum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rekap kas HARIAN: untuk satu tanggal, uang yang masuk/keluar di tiap kas/bank
 * beserta keterangannya (keterangan memakai logika yang sama dengan menu Arus Kas).
 *
 * Jurnal yang semua barisnya akun kas/bank (tarik tunai, setor, pindah bank)
 * tidak dihitung sebagai masuk/keluar; nilainya dipisah di 'mutasi_internal'.
 */
class RekapKasHarianService
{
    /**
     * @return array{akun: array<string,array>, rows: array, total_masuk: float, total_keluar: float, mutasi_internal: float}
     */
    public function hitungHari(Carbon $tgl): array
    {
        $arus = app(ArusKasPerAkunService::class);
        $namaAkun = $arus->getDaftarAkunKas();
        $kode = array_keys($namaAkun);
        $tglStr = $tgl->format('Y-m-d');

        $hasil = $arus->hitung($tgl->copy()->startOfDay(), $tgl->copy()->startOfDay(), $kode);

        // Jurnal yang hanya menyentuh akun kas/bank (pindah antar kas/bank)
        $internal = JurnalUmum::query()
            ->from('jurnal_umums as j')
            ->whereDate('j.tgl', $tglStr)
            ->whereIn('j.no_akun', $kode)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('jurnal_umums as x')
                    ->whereColumn('x.jurnal', 'j.jurnal')
                    ->where('x.no_akun', 'not like', '1101%');
            })
            ->pluck('j.jurnal')
            ->unique()
            ->all();
        $internal = array_flip(array_map('strval', $internal));

        $akun = [];
        $rows = [];
        $mutasi = 0.0;

        foreach ($hasil['baris'] as $b) {
            $isInternal = isset($internal[(string) $b['jurnal']]);
            $kolomBaris = [];
            foreach ($kode as $k) {
                $d = (float) ($b['kolom'][$k]['debit'] ?? 0);
                $c = (float) ($b['kolom'][$k]['kredit'] ?? 0);
                if ($d == 0 && $c == 0) {
                    continue;
                }
                if ($isInternal) {
                    $mutasi += $d; // sisi debit = nilai yang dipindahkan
                    continue;
                }
                $akun[$k] ??= [
                    'kode' => $k, 'nama' => $namaAkun[$k],
                    'masuk' => 0.0, 'keluar' => 0.0,
                ];
                $akun[$k]['masuk'] += $d;
                $akun[$k]['keluar'] += $c;
                $kolomBaris[$k] = ['masuk' => $d, 'keluar' => $c];
            }
            if ($kolomBaris) {
                $rows[] = ['jurnal' => $b['jurnal'], 'ket' => $b['deskripsi'], 'kolom' => $kolomBaris];
            }
        }

        ksort($akun);

        return [
            'akun' => $akun,
            'rows' => $rows,
            'total_masuk' => array_sum(array_column($akun, 'masuk')),
            'total_keluar' => array_sum(array_column($akun, 'keluar')),
            'mutasi_internal' => $mutasi,
        ];
    }
}
