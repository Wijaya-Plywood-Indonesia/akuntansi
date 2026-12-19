<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Nomor 1-72 (sudah tervalidasi) dibiarkan. Sisanya dirapikan lagi mulai 73 sesuai urutan dibuat. */
    public function up(): void
    {
        $nomor = 72;
        $ids = DB::table('penjualans')->where('no_urut', '>', 72)
            ->orderBy('created_at')->orderBy('id')->pluck('id');

        DB::table('penjualans')->where('no_urut', '>', 72)->update(['no_urut' => null]);

        foreach ($ids as $id) {
            DB::table('penjualans')->where('id', $id)->update(['no_urut' => ++$nomor]);
        }

        DB::table('penjualan_no_urut')->updateOrInsert(['id' => 1], ['terakhir' => $nomor]);
    }

    public function down(): void
    {
    }
};
