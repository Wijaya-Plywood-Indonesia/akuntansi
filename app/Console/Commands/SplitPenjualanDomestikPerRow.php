<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SplitPenjualanDomestikPerRow extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jurnal:split-penjualan-domestik {--dry-run : Simulasi tanpa menyimpan perubahan ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memecah jurnal penjualan domestik (4002.0 / penjualan_triplek) menjadi 1 header per item row tanpa mengisi id_barang';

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

        $totalHeaderDiproses = 0;
        $totalHeaderBaru = 0;
        $totalJuDipecah = 0;

        $run = function () use ($headers, $dryRun, &$totalHeaderDiproses, &$totalHeaderBaru, &$totalJuDipecah) {
            $maxNoJP = (int) (DB::table('jurnal_pembantu_headers')->max('no_jurnal_pembantu') ?? 0);
            $validPembeliIds = DB::table('pembelis')->pluck('id')->flip()->all();

            foreach ($headers as $header) {
                $items = DB::table('jurnal_pembantu_items')
                    ->where('jurnal_pembantu_header_id', $header->id)
                    ->orderBy('urut')
                    ->orderBy('id')
                    ->get();

                if ($items->count() <= 1) {
                    continue;
                }

                $totalHeaderDiproses++;
                $totalHeaderBaru += ($items->count() - 1);

                if (!$dryRun) {
                    // 1. Update header pertama untuk item pertama
                    $firstItem = $items->first();
                    $ketFirst = $firstItem->nama_barang ?: ($firstItem->keterangan ?: $header->keterangan);

                    DB::table('jurnal_pembantu_headers')
                        ->where('id', $header->id)
                        ->update([
                            'total_nilai' => $firstItem->jumlah ?? 0,
                            'keterangan' => $ketFirst,
                            'updated_at' => now(),
                        ]);

                    DB::table('jurnal_pembantu_items')
                        ->where('id', $firstItem->id)
                        ->update([
                            'urut' => 1,
                            'updated_at' => now(),
                        ]);

                    // 2. Buat header baru untuk setiap item berikutnya
                    foreach ($items->slice(1) as $item) {
                        $maxNoJP++;
                        $ketItem = $item->nama_barang ?: ($item->keterangan ?: $header->keterangan);

                        $newHeaderId = DB::table('jurnal_pembantu_headers')->insertGetId([
                            'no_jurnal_pembantu' => $maxNoJP,
                            'tgl_transaksi' => $header->tgl_transaksi,
                            'jenis_transaksi' => $header->jenis_transaksi,
                            'modul_asal' => $header->modul_asal,
                            'jurnal' => $header->jurnal,
                            'no_akun' => $header->no_akun,
                            'nama_akun' => $header->nama_akun,
                            'map' => $header->map,
                            'keterangan' => $ketItem,
                            'no_dokumen' => $header->no_dokumen,
                            'total_nilai' => $item->jumlah ?? 0,
                            'status' => $header->status,
                            'dibuat_oleh' => $header->dibuat_oleh,
                            'diposting_oleh' => $header->diposting_oleh,
                            'tgl_posting' => $header->tgl_posting,
                            'created_at' => $header->created_at ?? now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('jurnal_pembantu_items')
                            ->where('id', $item->id)
                            ->update([
                                'jurnal_pembantu_header_id' => $newHeaderId,
                                'urut' => 1,
                                'updated_at' => now(),
                            ]);
                    }
                }

                // 3. Patch jurnal_umums jika sudah diposting dan masih ter-merge
                if ($header->status === 'diposting' && $header->jurnal) {
                    $juRows = DB::table('jurnal_umums')
                        ->where('jurnal', $header->jurnal)
                        ->where('no_akun', $header->no_akun)
                        ->where('map', 'k')
                        ->orderBy('id')
                        ->get();

                    if ($juRows->count() === 1) {
                        $totalJuDipecah++;

                        if (!$dryRun) {
                            $juMerged = $juRows->first();

                            DB::table('jurnal_umums')
                                ->where('id', $juMerged->id)
                                ->delete();

                            foreach ($items as $item) {
                                $ketItem = $item->nama_barang ?: ($item->keterangan ?: $juMerged->keterangan);
                                $candidatePembeliId = $item->pihak_id ?? $juMerged->id_pembeli;
                                $idPembeli = ($candidatePembeliId !== null && isset($validPembeliIds[$candidatePembeliId]))
                                    ? $candidatePembeliId
                                    : null;

                                DB::table('jurnal_umums')->insert([
                                    'tgl' => $juMerged->tgl,
                                    'jurnal' => $juMerged->jurnal,
                                    'no_akun' => $juMerged->no_akun,
                                    'nama_akun' => $juMerged->nama_akun,
                                    'no-dokumen' => $juMerged->{'no-dokumen'},
                                    'nama' => $item->nama_pihak ?: ($item->nama_barang ?: $juMerged->nama),
                                    'keterangan' => $ketItem,
                                    'id_barang' => null,
                                    'id_pembeli' => $idPembeli,
                                    'id_supplier' => $juMerged->id_supplier,
                                    'banyak' => $item->banyak !== null ? round((float) $item->banyak, 4) : null,
                                    'm3' => $item->m3 !== null ? round((float) $item->m3, 4) : null,
                                    'harga' => round((float) ($item->jumlah ?? 0), 2),
                                    'hit_kbk' => '',
                                    'mm' => $item->mm ? mb_substr(trim((string) $item->mm), 0, 150) : null,
                                    'map' => 'k',
                                    'diposting_oleh' => $juMerged->diposting_oleh,
                                    'created_at' => $juMerged->created_at ?? now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        $this->info("Header diproses (punya > 1 item): {$totalHeaderDiproses}");
        $this->info("Header baru dibuat: {$totalHeaderBaru}");
        $this->info("Baris jurnal_umums ter-merge yang dipecah: {$totalJuDipecah}");

        return self::SUCCESS;
    }
}
