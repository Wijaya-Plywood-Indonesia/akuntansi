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
