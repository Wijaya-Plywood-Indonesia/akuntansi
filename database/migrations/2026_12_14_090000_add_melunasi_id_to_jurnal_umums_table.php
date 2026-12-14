<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jurnal_umums', 'melunasi_id')) {
            Schema::table('jurnal_umums', function (Blueprint $table) {
                // id baris piutang/hutang yang dilunasi oleh baris ini (boleh kosong).
                $table->unsignedBigInteger('melunasi_id')->nullable()->after('no-dokumen')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('jurnal_umums', 'melunasi_id')) {
            Schema::table('jurnal_umums', function (Blueprint $table) {
                $table->dropColumn('melunasi_id');
            });
        }
    }
};
