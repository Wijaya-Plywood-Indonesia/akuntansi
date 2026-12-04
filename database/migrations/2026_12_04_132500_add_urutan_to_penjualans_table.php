<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            if (! Schema::hasColumn('penjualans', 'urutan')) {
                $table->unsignedInteger('urutan')->nullable()->index()->after('id');
            }
        });

        // Inisialisasi urutan awal berdasarkan created_at terbaru (desc)
        $ids = DB::table('penjualans')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            DB::table('penjualans')
                ->where('id', $id)
                ->update(['urutan' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            if (Schema::hasColumn('penjualans', 'urutan')) {
                $table->dropColumn('urutan');
            }
        });
    }
};
