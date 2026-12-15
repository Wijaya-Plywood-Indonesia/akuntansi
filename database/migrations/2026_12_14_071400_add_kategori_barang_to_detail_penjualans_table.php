<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_details', function (Blueprint $table) {
            if (!Schema::hasColumn('penjualan_details', 'kategori_barang')) {
                $table->string('kategori_barang', 50)->nullable()->after('barang_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_details', function (Blueprint $table) {
            if (Schema::hasColumn('penjualan_details', 'kategori_barang')) {
                $table->dropColumn('kategori_barang');
            }
        });
    }
};
