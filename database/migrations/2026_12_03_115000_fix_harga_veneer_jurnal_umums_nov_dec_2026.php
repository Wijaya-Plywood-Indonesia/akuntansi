<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbaiki harga total (m3 * harga_referensi) pada jurnal produksi veneer
     * bulan 2026-11 dan 2026-12 yang sebelumnya salah mengambil referensi harga.
     */
    public function up(): void
    {
        $updates = [
            [7647, 16488360.00],
            [7649, 54470475.00],
            [7964, 53404875.00],
            [7965, 4906000.00],
            [7973, 49500.00],
            [8265, 87182550.00],
            [8634, 41980500.00],
            [8863, 85373550.00],
            [8864, 5915280.00],
            [8929, 11185720.00],
            [8930, 8875160.00],
            [8931, 4460625.00],
            [8932, 7314750.00],
            [8933, 20891025.00],
            [8934, 18630000.00],
            [8935, 19206000.00],
            [9201, 6963750.00],
            [9202, 30806440.00],
            [9203, 14985900.00],
            [9205, 247725.00],
            [9537, 69537825.00],
            [9764, 73131300.00],
            [10090, 76129875.00],
            [10316, 20108925.00],
            [10317, 10680975.00],
            [10321, 2205675.00],
            [10322, 154280.00],
            [10323, 11170125.00],
            [10324, 6291900.00],
            [10337, 90007650.00],
            [10665, 27725600.00],
            [10670, 22594600.00],
            [10686, 84753900.00],
            [10687, 24750.00],
            [10946, 14592000.00],
            [11246, 26139000.00],
            [11272, 98408700.00],
        ];

        foreach ($updates as [$id, $harga]) {
            DB::table('jurnal_umums')->where('id', $id)->update(['harga' => $harga]);
        }
    }

    public function down(): void
    {
        // Data correction migration; no automatic rollback.
    }
};
