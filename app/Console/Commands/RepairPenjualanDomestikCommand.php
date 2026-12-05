<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairPenjualanDomestikCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jurnal:repair-penjualan-domestik {--dry-run : Simulasi tanpa menyimpan perubahan ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memperbaiki total_nilai dan harga jurnal_umums pada penjualan domestik (4002.0) yang bernilai 0 karena jumlah NULL';

    /**
     * Hitung nilai total item jika kolom jumlah bernilai NULL.
     */
    private function resolveItemTotal(object $item): float
    {
        if ($item->jumlah !== null) {
            return (float) $item->jumlah;
        }

        $hitKbk = strtolower(trim((string) ($item->hit_kbk ?? '')));
        $harga = (float) ($item->harga ?? 0);

        if ($hitKbk === 'b') {
            return (float) ($item->banyak ?? 0) * $harga;
        }

        if (in_array($hitKbk, ['m', 'm3'], true)) {
            return (float) ($item->m3 ?? 0) * $harga;
        }

        return $harga;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->info('[DRY RUN] Tidak ada perubahan yang akan disimpan ke database.');
        }

        $headers = DB::table('jurnal_pembantu_headers')
            ->where('modul_asal', 'penjualan_triplek')
            ->where('no_akun', '4002.0')
            ->where('map', 'K')
            ->orderBy('id')
            ->get();

        $totalHeaderDiperbaiki = 0;
        $totalJurnalUmumDiperbaiki = 0;

        $run = function () use ($headers, $dryRun, &$totalHeaderDiperbaiki, &$totalJurnalUmumDiperbaiki) {
            $validPembeliIds = DB::table('pembelis')->pluck('id')->flip()->all();
            $jurnalPostedToRebuild = [];

            foreach ($headers as $header) {
                $items = DB::table('jurnal_pembantu_items')
                    ->where('jurnal_pembantu_header_id', $header->id)
                    ->orderBy('urut')
                    ->orderBy('id')
                    ->get();

                if ($items->isEmpty()) {
                    continue;
                }

                $hasNullJumlah = $items->contains(fn ($item) => $item->jumlah === null);
                if (!$hasNullJumlah) {
                    continue;
                }

                $computedTotal = round($items->sum(fn ($item) => $this->resolveItemTotal($item)), 4);

                if (abs((float) $header->total_nilai - $computedTotal) > 0.01) {
                    $totalHeaderDiperbaiki++;

                    if (!$dryRun) {
                        DB::table('jurnal_pembantu_headers')
                            ->where('id', $header->id)
                            ->update([
                                'total_nilai' => $computedTotal,
                                'updated_at' => now(),
                            ]);
                    }
                }

                if ($header->status === 'diposting' && $header->jurnal) {
                    $jurnalPostedToRebuild[(int) $header->jurnal] = true;
                }
            }

            foreach (array_keys($jurnalPostedToRebuild) as $noJurnal) {
                $juRows = DB::table('jurnal_umums')
                    ->where('jurnal', $noJurnal)
                    ->where('no_akun', '4002.0')
                    ->where('map', 'k')
                    ->orderBy('id')
                    ->get();

                if ($juRows->isEmpty()) {
                    continue;
                }

                $template = $juRows->first();

                $allItems = DB::table('jurnal_pembantu_items as jpi')
                    ->join('jurnal_pembantu_headers as jph', 'jph.id', '=', 'jpi.jurnal_pembantu_header_id')
                    ->where('jph.jurnal', $noJurnal)
                    ->where('jph.modul_asal', 'penjualan_triplek')
                    ->where('jph.no_akun', '4002.0')
                    ->where('jph.map', 'K')
                    ->orderBy('jph.id')
                    ->orderBy('jpi.urut')
                    ->orderBy('jpi.id')
                    ->select('jpi.*')
                    ->get();

                if ($allItems->isEmpty()) {
                    continue;
                }

                $totalJurnalUmumDiperbaiki++;

                if (!$dryRun) {
                    DB::table('jurnal_umums')
                        ->where('jurnal', $noJurnal)
                        ->where('no_akun', '4002.0')
                        ->where('map', 'k')
                        ->delete();

                    foreach ($allItems as $item) {
                        $ketItem = $item->nama_barang ?: ($item->keterangan ?: $template->keterangan);
                        $candidatePembeliId = $item->pihak_id ?? $template->id_pembeli;
                        $idPembeli = ($candidatePembeliId !== null && isset($validPembeliIds[$candidatePembeliId]))
                            ? $candidatePembeliId
                            : null;

                        DB::table('jurnal_umums')->insert([
                            'tgl' => $template->tgl,
                            'jurnal' => $template->jurnal,
                            'no_akun' => $template->no_akun,
                            'nama_akun' => $template->nama_akun,
                            'no-dokumen' => $template->{'no-dokumen'},
                            'nama' => $item->nama_pihak ?: ($item->nama_barang ?: $template->nama),
                            'keterangan' => $ketItem,
                            'id_barang' => null,
                            'id_pembeli' => $idPembeli,
                            'id_supplier' => $template->id_supplier,
                            'banyak' => $item->banyak !== null ? round((float) $item->banyak, 4) : null,
                            'm3' => $item->m3 !== null ? round((float) $item->m3, 4) : null,
                            'harga' => round($this->resolveItemTotal($item), 2),
                            'hit_kbk' => '',
                            'mm' => $item->mm ? mb_substr(trim((string) $item->mm), 0, 150) : null,
                            'map' => 'k',
                            'diposting_oleh' => $template->diposting_oleh,
                            'created_at' => $template->created_at ?? now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        $this->info("Header diperbaiki: {$totalHeaderDiperbaiki}");
        $this->info("Nomor jurnal di jurnal_umums yang di-rebuild: {$totalJurnalUmumDiperbaiki}");

        return self::SUCCESS;
    }
}
