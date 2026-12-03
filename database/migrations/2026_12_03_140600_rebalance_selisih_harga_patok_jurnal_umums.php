<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seimbangkan kembali akun 5069.* (Selisih harga patok produksi) pada 17 jurnal
     * yang baris veneer-nya diperbarui di migration 2026_12_03_115000.
     */
    public function up(): void
    {
        $updates = [
            [7640, 'd', 127470135.00],
            [7960, 'd', 142391115.00],
            [8262, 'd', 106724390.00],
            [8619, 'd', 151638720.00],
            [8858, 'd', 99273580.00],
            [8923, 'd', 75186190.00],
            [9196, 'd', 107906220.00],
            [9532, 'd', 127577725.00],
            [9757, 'd', 167280370.00],
            [10087, 'd', 100336335.00],
            [10314, 'd', 75606100.00],
            [10334, 'd', 103875100.00],
            [10661, 'd', 57121045.00],
            [10681, 'd', 95581910.00],
            [10951, 'd', 402431.00],
            [11251, 'k', 691658.00],
            [11269, 'd', 114396930.00],
        ];

        foreach ($updates as [$id, $map, $harga]) {
            DB::table('jurnal_umums')->where('id', $id)->update([
                'map' => $map,
                'harga' => $harga,
            ]);
        }
    }

    public function down(): void
    {
        // Data correction migration; no automatic rollback.
    }
};
