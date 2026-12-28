<?php

namespace App\Services;

use App\Models\JurnalUmum;
use App\Support\KeteranganOtomatis;
use App\Support\NomorJurnalBulanan;
use Carbon\Carbon;

/**
 * Rekap piutang per nota (akun 1122.x Piutang Usaha) dengan susunan seperti sheet "P SJ" di Excel:
 * kiri = piutang (debit), kanan = pelunasan (kredit), paling kanan = sisa.
 *
 * Satu nota = satu kelompok. Piutang ke-n dipasangkan dengan pelunasan ke-n (urut tanggal), sehingga nota
 * yang dibayar dicicil / dua kali memakai beberapa baris. Sisa dihitung berjalan per baris; baris terakhir
 * sebuah nota = sisa nota itu. Sisa 0 (atau selisih < Rp 1) = lunas.
 */
class RekapPiutangService
{
    public const PREFIX_AKUN = '1122';

    public const MODE_BELUM = 'belum';     // semua nota yang belum lunas per tanggal "sampai"
    public const MODE_PERIODE = 'periode'; // nota yang piutangnya timbul pada rentang tanggal

    /**
     * @param  string[]|null  $sertakan  nama pelanggan yang ikut saja (huruf kecil); null = semua
     * @param  string[]  $kecualikan  nama pelanggan yang dikeluarkan (huruf kecil)
     * @param  array<string,string[]>  $kecualikanAkun  nama (huruf kecil) => akun; nama itu dikeluarkan HANYA untuk akun tsb
     * @param  string[]  $akun  awalan nomor akun yang dibaca
     * @param  bool  $pasangPerAkun  pelunasan yang tetap tanpa pasangan dikurangkan dari piutang/hutang akun yang sama
     * @param  string  $sisiAwal  'd' = piutang (kiri = debit), 'k' = hutang (kiri = kredit)
     */
    public function hitung(Carbon $dari, Carbon $sampai, string $mode, ?array $sertakan, array $kecualikan, array $akun = [self::PREFIX_AKUN], string $sisiAwal = 'd', bool $pasangPerAkun = false, array $kecualikanAkun = []): array
    {
        // Mode "belum lunas": posisi per tanggal "sampai". Mode "periode": semua pelunasan yang sudah terjadi
        // untuk nota yang piutangnya timbul pada rentang (supaya pasangan lunasnya kelihatan).
        $baris = JurnalUmum::query()
            ->where(function ($q) use ($akun) {
                foreach ($akun as $prefix) {
                    $q->orWhere('no_akun', 'like', $prefix.'%');
                }
            })
            ->when($mode === self::MODE_BELUM, fn ($q) => $q->whereDate('tgl', '<=', $sampai->format('Y-m-d')))
            ->orderBy('tgl')
            ->orderBy('id')
            ->get();

        // Akun kas/bank lawan transaksi tiap jurnal pelunasan (untuk kolom "Masuk ke")
        $jurnalKredit = $baris->filter(fn ($b) => strtolower((string) $b->map) !== $sisiAwal)->pluck('jurnal')->unique()->values()->all();
        $akunKas = [];
        if ($jurnalKredit) {
            foreach (array_chunk($jurnalKredit, 1000) as $chunk) {
                JurnalUmum::query()
                    ->whereIn('jurnal', $chunk)
                    ->where('no_akun', 'like', '1101%')
                    ->orderBy('id')
                    ->get(['jurnal', 'nama_akun'])
                    ->each(function ($r) use (&$akunKas) {
                        $akunKas[$r->jurnal] ??= $r->nama_akun;
                    });
            }
        }

        // Kelompokkan per nota
        $grup = [];
        foreach ($baris as $b) {
            // Pihak tertentu dikeluarkan HANYA untuk akun tertentu (mis. Multijaya Forestindo: 2228.1 milik tab Piutang MJF).
            foreach ($kecualikanAkun as $namaKec => $daftarAkun) {
                if ($this->tanpaSpasi((string) $namaKec) === $this->tanpaSpasi((string) $b->nama)
                    && in_array((string) $b->no_akun, $daftarAkun, true)) {
                    continue 2;
                }
            }
            $kunci = $this->normal($b->no_dokumen) ?: 'jurnal-'.$b->jurnal.'|'.$b->no_akun.'|'.$this->normal($b->nama); // tanpa nota: per jurnal + akun + nama
            if (in_array($kunci, ['beban', 'hutang', 'piutang'], true)) { // dokumen umum dipakai banyak nota -> satu jurnal + nama = satu nota
                $kunci .= '|'.$this->normal($b->nama).'|'.$b->jurnal;
            }
            $grup[$kunci] ??= ['nota' => null, 'nama' => null, 'debit' => [], 'kredit' => []];
            $nilai = $this->nilai($b);
            if (strtolower((string) $b->map) === $sisiAwal) {
                $grup[$kunci]['debit'][] = [
                    'tgl' => $b->tgl->format('Y-m-d'),
                    'akun' => $b->nama_akun,
                    'no_akun' => (string) $b->no_akun,
                    'no' => NomorJurnalBulanan::tampil($b->jurnal),
                    'jurnal' => (int) $b->jurnal,
                    'id' => (int) $b->id,
                    'nota' => $this->rapikan($b->no_dokumen),
                    'nama' => $this->rapikan($b->nama),
                    'ket' => $this->ketPiutang($b->keterangan),
                    'nilai' => $nilai,
                ];
                $grup[$kunci]['nota'] ??= trim((string) preg_replace('/\s+/u', ' ', (string) $b->no_dokumen));
                $grup[$kunci]['nama'] ??= trim((string) $b->nama);
            } else {
                $grup[$kunci]['kredit'][] = [
                    'tgl' => $b->tgl->format('Y-m-d'),
                    'nilai' => $nilai,
                    'akun' => $b->nama_akun,
                    'no_akun' => (string) $b->no_akun,
                    'no' => NomorJurnalBulanan::tampil($b->jurnal),
                    'tujuan' => $b->melunasi_id ? (int) $b->melunasi_id : null,
                    'jurnal' => (int) $b->jurnal,
                    'id' => (int) $b->id,
                    'nota' => $this->rapikan($b->no_dokumen),
                    'nama' => $this->rapikan($b->nama),
                    'ket' => $this->ketPelunasan($b->keterangan) ?? ($akunKas[$b->jurnal] ?? null),
                    'ref' => preg_match('/^\s*([a-z]{2,4}\s*\d{3,5}-\d{3,5})\s*\/\//iu', (string) $b->keterangan, $m) ? $this->normal($m[1]) : null,
                ];
                $grup[$kunci]['nota'] ??= trim((string) preg_replace('/\s+/u', ' ', (string) $b->no_dokumen));
                $grup[$kunci]['nama'] ??= trim((string) $b->nama);
            }
        }

        // Nota yang punya debit 1122 sekaligus debit akun lain (mis. Titipan 2228.1) -> pakai 1122 saja,
        // supaya tidak terhitung dua kali.
        foreach ($grup as $k => $g) {
            $ada1122 = false;
            foreach ($g['debit'] as $d) {
                if (str_starts_with($d['no_akun'], self::PREFIX_AKUN)) {
                    $ada1122 = true;
                }
            }
            if ($ada1122) {
                $grup[$k]['debit'] = array_values(array_filter($g['debit'], fn ($d) => str_starts_with($d['no_akun'], self::PREFIX_AKUN)));
            }
        }

        // Kelompok tanpa piutang (mis. setoran/titipan dengan dokumen sama berulang) dipecah per baris
        $pecah = [];
        foreach ($grup as $k => $g) {
            if (! $g['debit'] && count($g['kredit']) > 1) {
                foreach ($g['kredit'] as $i => $kr) {
                    $pecah[$k.'#'.$i] = ['nota' => $kr['nota'], 'nama' => $kr['nama'], 'debit' => [], 'kredit' => [$kr]];
                }
            } else {
                $pecah[$k] = $g;
            }
        }
        $grup = $pecah;

        // Pelunasan yang sudah ditunjuk admin (kolom melunasi_id): langsung masuk ke grup piutang yang dituju.
        $grupDebitId = [];
        foreach ($grup as $k => $g) {
            foreach ($g['debit'] as $d) {
                $grupDebitId[$d['id']] = $k;
            }
        }
        foreach ($grup as $k => $g) {
            foreach ($g['kredit'] as $ki => $kr) {
                $tujuan = $kr['tujuan'] ?? null;
                if ($tujuan && isset($grupDebitId[$tujuan]) && $grupDebitId[$tujuan] !== $k) {
                    $grup[$grupDebitId[$tujuan]]['kredit'][] = $kr;
                    unset($grup[$k]['kredit'][$ki]);
                }
            }
            if (isset($grup[$k])) {
                $grup[$k]['kredit'] = array_values($grup[$k]['kredit']);
                if (! $grup[$k]['debit'] && ! $grup[$k]['kredit']) {
                    unset($grup[$k]);
                }
            }
        }

        // Pelunasan yang keterangannya menyebut nota asalnya ("bkl 1486-2901 // ..."): pasangkan ke nota itu.
        if ($pasangPerAkun) {
            foreach ($grup as $k => $g) {
                if ($g['debit'] || count($g['kredit']) !== 1 || empty($g['kredit'][0]['ref'])) {
                    continue;
                }
                $ref = $g['kredit'][0]['ref'];
                if ($ref !== $k && isset($grup[$ref]) && $grup[$ref]['debit']) {
                    $grup[$ref]['kredit'][] = $g['kredit'][0];
                    unset($grup[$k]);
                }
            }
        }

        // Pelunasan tanpa nota yang sama dengan piutangnya (mis. piutang berdokumen "piutang", lunasnya berdokumen
        // nota pembelian): cocokkan ke piutang pelanggan yang sama dengan nominal sama.
        foreach ($grup as $k => $g) {
            if ($g['debit'] || count($g['kredit']) !== 1) {
                continue;
            }
            $kr = $g['kredit'][0];
            $namaKr = $this->normal($kr['nama']);
            foreach ($grup as $k2 => $g2) {
                if ($k2 === $k || ! $g2['debit'] || $this->normal($g2['nama']) !== $namaKr) {
                    continue;
                }
                $sisaG = array_sum(array_column($g2['debit'], 'nilai')) - array_sum(array_column($g2['kredit'], 'nilai'));
                if (abs($sisaG - $kr['nilai']) < 1) {
                    $grup[$k2]['kredit'][] = $kr;
                    unset($grup[$k]);
                    break;
                }
            }
        }

        // Pelunasan yang masih tanpa pasangan:
        //  (1) kurangkan dari piutang/hutang atas nama yang sama yang masih bersisa (paling awal dulu);
        //  (2) kalau tidak ada, kurangkan dari piutang/hutang awalan tanpa nama pada akun yang sama
        //      (mis. hutang awalan satu angka yang lalu dicicil).
        if ($pasangPerAkun) {
            $sisaGrup = fn (array $g) => array_sum(array_column($g['debit'], 'nilai')) - array_sum(array_column($g['kredit'], 'nilai'));
            foreach ($grup as $k => $g) {
                if ($g['debit'] || count($g['kredit']) !== 1) {
                    continue;
                }
                $kr = $g['kredit'][0];
                $namaKr = $this->tanpaSpasi($kr['nama']);
                $tujuan = null;
                if ($namaKr !== '') {
                    // Pelunasan yang nominalnya sama persis dengan satu baris piutang atas nama yang sama (keterangan tidak dipakai)
                    foreach ($grup as $k2 => $g2) {
                        if ($k2 === $k || ! $g2['debit'] || $this->tanpaSpasi($g2['nama']) !== $namaKr || $sisaGrup($g2) < $kr['nilai'] - 0.5) {
                            continue;
                        }
                        foreach ($g2['debit'] as $db) {
                            if (abs($db['nilai'] - $kr['nilai']) < 0.5) {
                                $grup[$k2]['kredit'][] = $kr;
                                unset($grup[$k]);
                                continue 3;
                            }
                        }
                    }
                }
                if ($namaKr !== '') {
                    // Alokasi urut (yang paling awal dulu) ke piutang atas nama yang sama; kalau pelunasan lebih besar
                    // dari sisa satu nota, sisanya lanjut ke nota berikutnya supaya tidak ada nota yang jadi minus.
                    $sisaKr = $kr['nilai'];
                    foreach ($grup as $k2 => $g2) {
                        if ($sisaKr <= 0.5) {
                            break;
                        }
                        if ($k2 === $k || ! $g2['debit'] || $this->tanpaSpasi($g2['nama']) !== $namaKr) {
                            continue;
                        }
                        $ruang = $sisaGrup($g2);
                        if ($ruang <= 0.5) {
                            continue;
                        }
                        $bagian = min($ruang, $sisaKr);
                        $grup[$k2]['kredit'][] = ['nilai' => $bagian] + $kr;
                        $sisaKr -= $bagian;
                    }
                    if ($sisaKr < $kr['nilai'] - 0.5) {
                        if ($sisaKr > 0.5) {
                            $grup[$k]['kredit'][0]['nilai'] = $sisaKr; // sisa yang tidak punya tujuan tetap tampil sendiri
                        } else {
                            unset($grup[$k]);
                        }
                        continue;
                    }
                }
                foreach ($grup as $k2 => $g2) {
                    if ($k2 !== $k && $g2['debit'] && $this->tanpaSpasi($g2['nama']) === ''
                        && $g2['debit'][0]['no_akun'] === $kr['no_akun'] && $sisaGrup($g2) > 0.5) {
                        $tujuan = $k2;
                        break;
                    }
                }
                if ($tujuan !== null) {
                    $grup[$tujuan]['kredit'][] = $kr;
                    unset($grup[$k]);
                }
            }
        }

        $hasil = [];
        $total = ['piutang' => 0.0, 'pelunasan' => 0.0, 'sisa' => 0.0, 'nota_belum' => 0, 'nota' => 0];

        foreach ($grup as $g) {
            $nama = $this->tanpaSpasi($g['nama']);
            if ($sertakan !== null && ! in_array($nama, array_map([$this, 'tanpaSpasi'], $sertakan), true)) {
                continue;
            }
            if (in_array($nama, array_map([$this, 'tanpaSpasi'], $kecualikan), true)) {
                continue;
            }

            $tglAwal = $g['debit'][0]['tgl'] ?? ($g['kredit'][0]['tgl'] ?? null);
            if ($mode === self::MODE_PERIODE) {
                $d1 = $dari->format('Y-m-d');
                $d2 = $sampai->format('Y-m-d');
                $masuk = $tglAwal >= $d1 && $tglAwal <= $d2;
                if (! $masuk && $pasangPerAkun) { // tab Hutang / Piutang BK BM: pelunasan pada rentang juga ikut tampil
                    foreach (array_merge($g['debit'], $g['kredit']) as $e) {
                        if ($e['tgl'] >= $d1 && $e['tgl'] <= $d2) {
                            $masuk = true;
                            break;
                        }
                    }
                }
                if (! $masuk) {
                    continue;
                }
            }

            $rows = [];
            $sisa = 0.0;
            if ($pasangPerAkun) {
                // Pasangkan per baris: nominal yang sama dulu, sisanya berurutan. Sisa tiap baris = piutang - pelunasan baris itu.
                $debit = $g['debit'];
                $kredit = $g['kredit'];
                $pasang = array_fill(0, count($debit), null);
                foreach ($kredit as $ki => $kr) { // ditunjuk admin: pasangan pasti
                    if (! empty($kr['tujuan'])) {
                        foreach ($debit as $di => $db) {
                            if ($pasang[$di] === null && $db['id'] === $kr['tujuan']) {
                                $pasang[$di] = $ki;
                                unset($kredit[$ki]);
                                break;
                            }
                        }
                    }
                }
                foreach ($kredit as $ki => $kr) {
                    foreach ($debit as $di => $db) {
                        if ($pasang[$di] === null && abs($db['nilai'] - $kr['nilai']) < 0.5) {
                            $pasang[$di] = $ki;
                            unset($kredit[$ki]);
                            break;
                        }
                    }
                }
                $sisaKredit = array_values($kredit);
                foreach ($debit as $di => $db) {
                    $kr = null;
                    if ($pasang[$di] !== null) {
                        $kr = $g['kredit'][$pasang[$di]];
                    } elseif ($sisaKredit) {
                        $kr = array_shift($sisaKredit);
                    }
                    $rows[] = ['debit' => $db, 'kredit' => $kr, 'sisa' => $db['nilai'] - ($kr['nilai'] ?? 0)];
                    $sisa += $db['nilai'] - ($kr['nilai'] ?? 0);
                }
                $berjalan = []; // sisa berjalan per baris piutang
                foreach ($rows as $ri => $rw) {
                    $berjalan[$ri] = $rw['sisa'];
                }
                foreach ($rows as $ri => $rw) {
                    $rows[$ri]['efek'] = $rw['sisa'];
                }
                foreach ($sisaKredit as $kr) {
                    // Pelunasan tambahan: dikurangkan dari sisa terakhir baris piutang, tampil sebagai sisa berjalan.
                    $target = null;
                    foreach ($berjalan as $ri => $v) {
                        if ($rows[$ri]['debit'] && $v > 0.5) {
                            $target = $ri;
                        }
                    }
                    if ($target !== null) {
                        $berjalan[$target] -= min($berjalan[$target], $kr['nilai']);
                        $tampil = $berjalan[$target];
                    } else {
                        $tampil = -$kr['nilai'];
                    }
                    $rows[] = ['debit' => null, 'kredit' => $kr, 'sisa' => $tampil, 'efek' => -$kr['nilai']];
                    $sisa -= $kr['nilai'];
                }
            } else {
                $n = max(count($g['debit']), count($g['kredit']));
                for ($i = 0; $i < $n; $i++) {
                    $d = $g['debit'][$i] ?? null;
                    $k = $g['kredit'][$i] ?? null;
                    $sisa += ($d['nilai'] ?? 0) - ($k['nilai'] ?? 0);
                    $rows[] = ['debit' => $d, 'kredit' => $k, 'sisa' => $sisa];
                }
            }

            $piutang = array_sum(array_column($g['debit'], 'nilai'));
            $pelunasan = array_sum(array_column($g['kredit'], 'nilai'));

            // Tab Hutang / Piutang BK BM, mode "Sesuai tanggal": hanya baris yang piutang atau pelunasannya
            // terjadi pada rentang tanggal; baris lama yang tidak ada kejadian di rentang tidak ikut tampil.
            if ($pasangPerAkun && $mode === self::MODE_PERIODE) {
                $d1 = $dari->format('Y-m-d');
                $d2 = $sampai->format('Y-m-d');
                $rows = array_values(array_filter($rows, function ($r) use ($d1, $d2) {
                    foreach ([$r['debit'], $r['kredit']] as $e) {
                        if ($e && $e['tgl'] >= $d1 && $e['tgl'] <= $d2) {
                            return true;
                        }
                    }

                    return false;
                }));
                if (! $rows) {
                    continue;
                }
                $piutang = array_sum(array_map(fn ($r) => $r['debit']['nilai'] ?? 0, $rows));
                $pelunasan = array_sum(array_map(fn ($r) => $r['kredit']['nilai'] ?? 0, $rows));
                $sisa = array_sum(array_map(fn ($r) => $r['efek'] ?? $r['sisa'], $rows));
            }

            $sisaAkhir = abs($sisa) < 1 ? 0.0 : $sisa;
            if ($mode === self::MODE_BELUM && $sisaAkhir == 0.0) {
                continue;
            }

            $total['piutang'] += $piutang;
            $total['pelunasan'] += $pelunasan;
            $total['sisa'] += $sisaAkhir;
            $total['nota']++;
            if ($sisaAkhir != 0.0) {
                $total['nota_belum']++;
            }

            $hasil[] = [
                'nota' => $g['nota'],
                'nama' => $g['nama'],
                'tgl' => $tglAwal,
                'rows' => $rows,
                'piutang' => $piutang,
                'pelunasan' => $pelunasan,
                'sisa' => $sisaAkhir,
                'belum' => $sisaAkhir != 0.0,
            ];
        }

        usort($hasil, fn ($a, $b) => [$a['tgl'], $a['nota']] <=> [$b['tgl'], $b['nota']]);

        return ['grup' => $hasil, 'total' => $total];
    }

    private function rapikan(?string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $teks));
    }

    /** Keterangan piutang: buang teks otomatis ("Tagihan piutang ...") dan ekor "| Nota: ...". */
    private function ketPiutang(?string $teks): ?string
    {
        $teks = KeteranganOtomatis::bersihkan($teks);
        $teks = preg_replace('/\s*\|?\s*Nota:.*$/iu', '', (string) $teks);
        $teks = trim((string) $teks, " |\t\n\r");
        if ($teks === '' || preg_match('/^Tagihan piutang/iu', $teks)) {
            return null;
        }

        return $teks;
    }

    /** Nama untuk perbandingan: huruf kecil, tanpa spasi ("Multi Jaya" = "Multijaya"). */
    private function tanpaSpasi(?string $teks): string
    {
        return preg_replace('/\s+/u', '', mb_strtolower((string) $teks));
    }

    private function normal(?string $teks): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $teks)));
    }

    /** Keterangan pelunasan: tanpa teks otomatis ("Metode bayar ERP: ...") dan tanpa ekor "| Nota: ...". */
    private function ketPelunasan(?string $teks): ?string
    {
        $teks = KeteranganOtomatis::bersihkan($teks);
        $teks = preg_replace('/\s*\|?\s*Nota:.*$/iu', '', (string) $teks);
        $teks = trim((string) $teks, " |\t\n\r");

        return $teks !== '' ? $teks : null;
    }

    private function nilai(JurnalUmum $b): float
    {
        return match (strtolower((string) ($b->hit_kbk ?? ''))) {
            'b' => (float) ($b->banyak ?? 0) * (float) ($b->harga ?? 0),
            'm' => (float) ($b->m3 ?? 0) * (float) ($b->harga ?? 0),
            default => (float) ($b->harga ?? 0),
        };
    }
}
