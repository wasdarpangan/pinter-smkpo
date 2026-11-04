<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batas upload global (Pengaturan -> Batas Upload): ukuran maksimum dalam MB dan
 * daftar tipe file yang diizinkan (JSON berisi key dari config/upload.php).
 * Nilai kosong berarti default: 50 MB dan semua tipe pada daftar tetap, sehingga
 * perilaku upload yang ada tidak berubah setelah migrasi.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('apps', function (Blueprint $table) {
            $table->integer('upload_max_size_mb')->nullable();
            $table->text('upload_allowed_types')->nullable();
        });
    }

    public function down()
    {
        Schema::table('apps', function (Blueprint $table) {
            $table->dropColumn(['upload_max_size_mb', 'upload_allowed_types']);
        });
    }
};
