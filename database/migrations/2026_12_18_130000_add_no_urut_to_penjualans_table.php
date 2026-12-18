<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MULAI = '2026-12-01';

    public function up(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            if (! Schema::hasColumn('penjualans', 'no_urut')) {
                $table->unsignedInteger('no_urut')->nullable()->unique();
            }
        });

        if (! Schema::hasTable('penjualan_no_urut')) {
            Schema::create('penjualan_no_urut', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedInteger('terakhir')->default(0);
            });
        }

        // Nota yang sudah ada sejak 1 Desember 2026 diberi nomor sesuai urutan pembuatannya (batal pun dihitung).
        $nomor = (int) (DB::table('penjualan_no_urut')->where('id', 1)->value('terakhir') ?? 0);

        $ids = DB::table('penjualans')
            ->whereNull('no_urut')
            ->where(function ($q) {
                $q->whereDate('tanggal', '>=', self::MULAI)->orWhereDate('created_at', '>=', self::MULAI);
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            DB::table('penjualans')->where('id', $id)->update(['no_urut' => ++$nomor]);
        }

        DB::table('penjualan_no_urut')->updateOrInsert(['id' => 1], ['terakhir' => $nomor]);
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_no_urut');

        Schema::table('penjualans', function (Blueprint $table) {
            if (Schema::hasColumn('penjualans', 'no_urut')) {
                $table->dropUnique(['no_urut']);
                $table->dropColumn('no_urut');
            }
        });
    }
};
