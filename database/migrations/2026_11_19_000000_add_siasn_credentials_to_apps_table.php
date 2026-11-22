<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kredensial SIASN di Pengaturan -> SIASN (khusus Super Admin): base URL,
 * username, dan password. Username dan password disimpan terenkripsi oleh model
 * (cast EncryptedOrNull), sehingga kolomnya bertipe text.
 *
 * Kolom baru selalu kosong dan tidak ada data yang diubah: SIASN_BASE_URL,
 * SIASN_USERNAME, dan SIASN_PASSWORD dari env tetap dipakai sampai Super Admin
 * mengisi Pengaturan.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('apps', function (Blueprint $table) {
            $table->string('siasn_base_url', 255)->nullable();
            $table->text('siasn_username')->nullable();
            $table->text('siasn_password')->nullable();
        });
    }

    public function down()
    {
        Schema::table('apps', function (Blueprint $table) {
            $table->dropColumn(['siasn_base_url', 'siasn_username', 'siasn_password']);
        });
    }
};
