<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class SyncHppVeneerCommand extends Command
{
    protected $signature = 'veneer:sync-hpp
                            {--dry-run : Simulasi tanpa menyimpan perubahan ke database}
                            {--erp-host=host.docker.internal : Host database ERP}
                            {--erp-port=3307 : Port database ERP}
                            {--erp-db=wahana_dec_1 : Nama database ERP}
                            {--erp-user=root : Username database ERP}
                            {--erp-pass=root : Password database ERP}';

    protected $description = 'Replace semua harga HPP (harga_beli) barang veneer di akuntansi berdasarkan referensi_harga_produksi di erp-system';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->configureErpConnection();

        try {
            $referensi = DB::connection('erp_ref')
                ->table('referensi_harga_produksi as r')
                ->join('jenis_kayus as jk', 'r.id_jenis_kayu', '=', 'jk.id')
                ->whereIn('r.id_kategori_barang', [7, 8, 9, 11])
                ->select('r.*', 'jk.kode_kayu', 'jk.nama_kayu')
                ->get();
        } catch (\Throwable $e) {
            $this->error('Gagal koneksi ke database ERP: ' . $e->getMessage());
            return self::FAILURE;
        }

        if ($referensi->isEmpty()) {
            $this->warn('Tidak ada data referensi harga veneer di database ERP.');
            return self::FAILURE;
        }

        $this->info("Berhasil memuat {$referensi->count()} baris referensi harga veneer dari ERP.");

        $barangs = DB::table('barangs')
            ->whereIn('id_kategori', [7, 8, 9])
            ->orderBy('id')
            ->get(['id', 'kode_barang', 'nama_barang', 'id_kategori', 'harga_beli']);

        $this->info("Ditemukan {$barangs->count()} barang veneer di akuntansi.");

        $updated = 0;
        $unchanged = 0;
        $unmatched = [];

        foreach ($barangs as $barang) {
            $parsed = $this->parseNamaBarang($barang->nama_barang, (int) $barang->id_kategori);

            if (! $parsed) {
                $unmatched[] = [
                    'id' => $barang->id,
                    'nama' => $barang->nama_barang,
                    'alasan' => 'Format nama_barang tidak dikenali',
                ];
                continue;
            }

            $ref = $this->findMatchingReferensi($referensi, $parsed);
            $hargaBaru = $ref
                ? (float) $ref->harga
                : $this->getFallbackHarga($parsed);

            if ($hargaBaru === null) {
                $unmatched[] = [
                    'id' => $barang->id,
                    'nama' => $barang->nama_barang,
                    'alasan' => "Tidak ada referensi untuk kayu={$parsed['kode_kayu']}, bagian={$parsed['bagian']}, tebal={$parsed['tebal']}, grade={$parsed['grade']}",
                ];
                continue;
            }
            $hargaLama = (float) ($barang->harga_beli ?? 0);

            if (abs($hargaBaru - $hargaLama) < 0.01) {
                $unchanged++;
                continue;
            }

            if (! $dryRun) {
                DB::table('barangs')
                    ->where('id', $barang->id)
                    ->update([
                        'harga_beli' => $hargaBaru,
                        'updated_at' => now(),
                    ]);
            }

            $updated++;
        }

        $modeLabel = $dryRun ? '[DRY-RUN] ' : '';
        $this->newLine();
        $this->info("{$modeLabel}Ringkasan Sync HPP Veneer:");
        $this->line("- Total barang veneer : {$barangs->count()}");
        $this->line("- Diperbarui          : {$updated}");
        $this->line("- Sudah sesuai        : {$unchanged}");
        $this->line("- Tidak cocok         : " . count($unmatched));

        if (! empty($unmatched)) {
            $this->newLine();
            $this->warn('Contoh barang yang tidak memiliki referensi harga (maks 30):');
            $this->table(
                ['ID', 'Nama Barang', 'Alasan'],
                array_slice($unmatched, 0, 30)
            );
        }

        return self::SUCCESS;
    }

    private function configureErpConnection(): void
    {
        Config::set('database.connections.erp_ref', [
            'driver' => 'mysql',
            'host' => $this->option('erp-host'),
            'port' => $this->option('erp-port'),
            'database' => $this->option('erp-db'),
            'username' => $this->option('erp-user'),
            'password' => $this->option('erp-pass'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ]);

        DB::purge('erp_ref');
    }

    private function parseNamaBarang(string $nama, int $kategoriId): ?array
    {
        // Contoh:
        // Veneer Basah Face Back S 244x122x0.5mm grade UTY
        // Veneer Basah Core Sengon 122x65x3,7mm grade 1
        // Veneer Jadi Core S 244x65x1.8 grade 3
        $pattern = '/^Veneer\s+(Basah|Kering|Jadi)\s+(Face\s+Back|Core|PPC)\s+([A-Za-z]+)\s+\d+(?:[.,]\d+)?x\d+(?:[.,]\d+)?x(\d+(?:[.,]\d+)?)(?:mm)?\s+(?:grade\s+)?(\w+)$/i';

        if (! preg_match($pattern, trim($nama), $matches)) {
            return null;
        }

        $bagianRaw = strtolower(preg_replace('/\s+/', '', $matches[2]));
        $kodeKayu = strtolower($matches[3]);
        if (! in_array($kodeKayu, ['s', 'sengon'], true)) {
            // Semua jenis kayu selain Sengon (s) mengikuti harga Meranti (m)
            $kodeKayu = 'm';
        } else {
            $kodeKayu = 's';
        }
        $tebal = (float) str_replace(',', '.', $matches[4]);
        $gradeRaw = strtoupper($matches[5]);

        if (in_array($gradeRaw, ['AF', 'AFF'], true)) {
            $bagianRaw = 'ppc';
        }

        $grade = match (true) {
            $gradeRaw === 'UTY' => 5,
            in_array($gradeRaw, ['AF', 'AFF'], true) => 0,
            is_numeric($gradeRaw) => (int) $gradeRaw,
            default => 5,
        };

        return [
            'kategori_id' => $kategoriId,
            'bagian' => $bagianRaw, // faceback, core, ppc
            'kode_kayu' => $kodeKayu,
            'tebal' => $tebal,
            'grade' => $grade,
        ];
    }

    private function findMatchingReferensi($referensi, array $parsed): ?object
    {
        $kategoriMap = [
            7 => 'basah',
            8 => 'kering',
            9 => 'jadi',
        ];
        $tahap = $kategoriMap[$parsed['kategori_id']] ?? '';

        return $referensi->first(function ($ref) use ($parsed, $tahap) {
            if (strtolower((string) $ref->kode_kayu) !== $parsed['kode_kayu']) {
                return false;
            }

            $refNama = strtolower((string) $ref->nama);

            if ($parsed['bagian'] === 'ppc') {
                return (int) $ref->id_kategori_barang === 11
                    && str_contains($refNama, $tahap);
            }

            if ((int) $ref->id_kategori_barang !== $parsed['kategori_id']) {
                return false;
            }

            if ($parsed['bagian'] === 'core' && ! str_contains($refNama, 'core')) {
                return false;
            }

            if ($parsed['bagian'] === 'faceback' && ! (str_contains($refNama, 'face') || str_contains($refNama, 'back'))) {
                return false;
            }

            if ($ref->t_min !== null && $parsed['tebal'] < (float) $ref->t_min) {
                return false;
            }
            if ($ref->t_max !== null && $parsed['tebal'] > (float) $ref->t_max) {
                return false;
            }

            if ($ref->kw_min !== null && $parsed['grade'] < (int) $ref->kw_min) {
                return false;
            }
            if ($ref->kw_max !== null && $parsed['grade'] > (int) $ref->kw_max) {
                return false;
            }

            return true;
        });
    }

    private function getFallbackHarga(array $parsed): ?float
    {
        $kat = $parsed['kategori_id']; // 7=Basah, 8=Kering, 9=Jadi
        $kayu = $parsed['kode_kayu'];  // s=Sengon, m=Meranti
        $bagian = $parsed['bagian'];   // faceback, core, ppc
        $grade = $parsed['grade'];

        if ($bagian === 'ppc') {
            return $kayu === 's' ? 1500000.0 : 1700000.0;
        }

        if ($bagian === 'core') {
            if ($kayu === 's') {
                return match ($kat) {
                    7 => 1700000.0,
                    8 => 2000000.0,
                    9 => 2250000.0,
                    default => null,
                };
            }

            return match ($kat) {
                7 => 2100000.0,
                8 => 2500000.0,
                9 => 2800000.0,
                default => null,
            };
        }

        if ($bagian === 'faceback') {
            if ($kayu === 's') {
                return match ($kat) {
                    7 => 2700000.0,
                    8 => 3050000.0,
                    9 => 4000000.0,
                    default => null,
                };
            }

            // Meranti: Face (grade 1-2) vs Back (grade 3-5)
            $isFace = $grade >= 1 && $grade <= 2;

            return match ($kat) {
                7 => 8000000.0,
                8 => 8500000.0,
                9 => $isFace ? 12500000.0 : 10000000.0,
                default => null,
            };
        }

        return null;
    }
}
