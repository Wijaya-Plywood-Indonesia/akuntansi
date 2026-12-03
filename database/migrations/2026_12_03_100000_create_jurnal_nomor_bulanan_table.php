<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor jurnal BULANAN (reset ke 1 tiap tanggal 1), berlaku mulai 2026-12-01.
 *
 * - Kolom `jurnal` di tabel lain TIDAK diubah: tetap nomor internal (kunci relasi
 *   jurnal pembantu, jurnal umum, lampiran, arus kas, dst).
 * - Tabel ini hanya memetakan nomor internal -> nomor yang dilihat user
 *   (periode YYYY-MM + no). Jurnal bertanggal sebelum 2026-12-01 TIDAK dipetakan:
 *   nomornya tetap nomor lama apa adanya.
 * - Jurnal Desember yang sudah ada diberi nomor 1,2,3,... menurut urutan nomor
 *   internal (= urutan posting) di bulannya.
 */
return new class extends Migration
{
    private const MULAI = '2026-12-01';

    public function up(): void
    {
        Schema::create('jurnal_nomor_bulanan', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('jurnal')->unique();   // nomor internal
            $table->char('periode', 7);                    // YYYY-MM
            $table->unsignedInteger('no');                 // nomor yang dilihat user
            $table->timestamps();

            $table->unique(['periode', 'no']);
        });

        // Backfill jurnal yang sudah ada di Jurnal Umum pada/setelah tanggal mulai.
        $rows = DB::table('jurnal_umums')
            ->whereNotNull('jurnal')
            ->where('tgl', '>=', self::MULAI)
            ->groupBy('jurnal')
            ->selectRaw('jurnal, MIN(tgl) AS tgl_awal')
            ->orderBy('jurnal')
            ->get();

        $urut = [];
        foreach ($rows as $r) {
            $periode = substr((string) $r->tgl_awal, 0, 7);
            $urut[$periode] = ($urut[$periode] ?? 0) + 1;

            DB::table('jurnal_nomor_bulanan')->insert([
                'jurnal' => (int) $r->jurnal,
                'periode' => $periode,
                'no' => $urut[$periode],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_nomor_bulanan');
    }
};
