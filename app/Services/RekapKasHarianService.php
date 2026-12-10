<?php

namespace App\Services;

use App\Models\JurnalUmum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rekap kas untuk satu rentang tanggal (bisa 1 hari): saldo awal, masuk, keluar,
 * dan sisa kas tiap kas/bank, plus rincian transaksi (keterangan sama dengan menu Arus Kas).
 *
 * Perpindahan antar kas/bank (jurnal yang semua barisnya akun 1101.x: tarik tunai,
 * setor, pindah bank) tidak dihitung sebagai masuk/keluar, tetapi dipisah sebagai
 * 'pindah' supaya  saldo awal + masuk - keluar + pindah = sisa.
 */
class RekapKasHarianService
{
    /**
     * @param  string[]|null  $pilih  kode akun yang ditampilkan; null = otomatis (yang ada pergerakan)
     * @return array{
     *   daftar: array<string,string>, otomatis: string[], terpilih: string[],
     *   akun: array<string,array>, rows: array, total: array
     * }
     */
    public function hitung(Carbon $start, Carbon $end, ?array $pilih = null): array
    {
        $arus = app(ArusKasPerAkunService::class);
        $daftar = $arus->getDaftarAkunKas();
        $semua = array_keys($daftar);

        $hasil = $arus->hitung($start->copy()->startOfDay(), $end->copy()->startOfDay(), $semua);

        // Jurnal yang hanya menyentuh akun kas/bank (perpindahan antar kas/bank)
        $internal = JurnalUmum::query()
            ->from('jurnal_umums as j')
            ->whereBetween('j.tgl', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->whereIn('j.no_akun', $semua)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('jurnal_umums as x')
                    ->whereColumn('x.jurnal', 'j.jurnal')
                    ->where('x.no_akun', 'not like', '1101%');
            })
            ->pluck('j.jurnal')
            ->unique()
            ->map(fn ($j) => (string) $j)
            ->flip()
            ->all();

        // Masuk/keluar operasional per akun (tanpa perpindahan antar kas)
        $ops = [];
        foreach ($semua as $k) {
            $ops[$k] = ['masuk' => 0.0, 'keluar' => 0.0];
        }
        $rowsSemua = [];
        foreach ($hasil['baris'] as $b) {
            if (isset($internal[(string) $b['jurnal']])) {
                // Perpindahan antar kas/bank: tampil sebagai baris tersendiri, tidak dihitung masuk/keluar.
                $kolomP = [];
                $dari = [];
                $ke = [];
                foreach ($semua as $k) {
                    $d = (float) ($b['kolom'][$k]['debit'] ?? 0);
                    $c = (float) ($b['kolom'][$k]['kredit'] ?? 0);
                    if ($d == 0 && $c == 0) {
                        continue;
                    }
                    $kolomP[$k] = ['masuk' => $d, 'keluar' => $c];
                    if ($c > $d) {
                        $dari[] = $daftar[$k];
                    } elseif ($d > $c) {
                        $ke[] = $daftar[$k];
                    }
                }
                if ($kolomP) {
                    $rowsSemua[] = [
                        'jurnal' => $b['jurnal'], 'tgl' => $b['tgl'], 'pindah' => true,
                        'ket' => 'Pindah kas/bank: '.($dari ? implode(', ', $dari) : '-').' → '.($ke ? implode(', ', $ke) : '-'),
                        'kolom' => $kolomP,
                    ];
                }
                continue;
            }
            $kolom = [];
            foreach ($semua as $k) {
                $d = (float) ($b['kolom'][$k]['debit'] ?? 0);
                $c = (float) ($b['kolom'][$k]['kredit'] ?? 0);
                if ($d == 0 && $c == 0) {
                    continue;
                }
                $kolom[$k] = ['masuk' => $d, 'keluar' => $c];
                $ops[$k]['masuk'] += $d;
                $ops[$k]['keluar'] += $c;
            }
            if ($kolom) {
                $rowsSemua[] = ['jurnal' => $b['jurnal'], 'tgl' => $b['tgl'], 'ket' => $b['deskripsi'], 'kolom' => $kolom];
            }
        }

        $akun = [];
        $otomatis = [];
        foreach ($semua as $k) {
            $gerak = ($hasil['total_masuk'][$k] ?? 0) != 0 || ($hasil['total_keluar'][$k] ?? 0) != 0;
            $netTotal = ($hasil['total_masuk'][$k] ?? 0) - ($hasil['total_keluar'][$k] ?? 0);
            $akun[$k] = [
                'kode' => $k,
                'nama' => $daftar[$k],
                'awal' => (float) ($hasil['saldo_awal'][$k] ?? 0),
                'masuk' => $ops[$k]['masuk'],
                'keluar' => $ops[$k]['keluar'],
                'pindah' => $netTotal - ($ops[$k]['masuk'] - $ops[$k]['keluar']),
                'sisa' => (float) ($hasil['saldo_akhir'][$k] ?? 0),
                'gerak' => $gerak,
            ];
            if ($gerak) {
                $otomatis[] = $k;
            }
        }

        $terpilih = $pilih === null
            ? $otomatis
            : array_values(array_intersect($semua, $pilih));

        $akunTampil = array_intersect_key($akun, array_flip($terpilih));

        $rows = [];
        foreach ($rowsSemua as $r) {
            $kolom = array_intersect_key($r['kolom'], array_flip($terpilih));
            if ($kolom) {
                $r['kolom'] = $kolom;
                $rows[] = $r;
            }
        }

        $total = ['awal' => 0.0, 'masuk' => 0.0, 'keluar' => 0.0, 'pindah' => 0.0, 'sisa' => 0.0];
        foreach ($akunTampil as $a) {
            foreach (array_keys($total) as $f) {
                $total[$f] += $a[$f];
            }
        }

        return [
            'daftar' => $daftar,
            'otomatis' => $otomatis,
            'terpilih' => $terpilih,
            'akun' => $akunTampil,
            'rows' => $rows,
            'total' => $total,
        ];
    }
}
