<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nomor urut dimulai 1 dari nota "SJ 1202-01" (nota pertama setelah reset).
     * Nota sebelumnya (SJ 9993 dst) tidak diberi nomor. Batal tetap dihitung.
     */
    public function up(): void
    {
        $awal = DB::table('penjualans')->where('no_nota', 'SJ 1202-01')->orderBy('id')->first();
        if (! $awal) {
            return;
        }

        DB::table('penjualans')->update(['no_urut' => null]);

        $nomor = 0;
        $ids = DB::table('penjualans')
            ->where(function ($q) use ($awal) {
                $q->where('created_at', '>', $awal->created_at)
                  ->orWhere(function ($q2) use ($awal) {
                      $q2->where('created_at', $awal->created_at)->where('id', '>=', $awal->id);
                  });
            })
            ->orderBy('created_at')->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            DB::table('penjualans')->where('id', $id)->update(['no_urut' => ++$nomor]);
        }

        DB::table('penjualan_no_urut')->updateOrInsert(['id' => 1], ['terakhir' => $nomor]);
    }

    public function down(): void
    {
    }
};
