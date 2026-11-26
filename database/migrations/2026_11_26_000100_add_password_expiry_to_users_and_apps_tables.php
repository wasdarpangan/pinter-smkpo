<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Masa berlaku password (Pengaturan -> Keamanan Akun).
 *
 * - users.password_changed_at: kapan password terakhir diganti. Akun yang sudah ada
 *   diisi waktu migrasi, sehingga hitungan masa berlaku dimulai dari tanggal deploy
 *   dan tidak ada user yang langsung dipaksa ganti password.
 * - users.must_change_password: password dibuat atau di-reset Admin; user wajib
 *   menggantinya sendiri saat login berikutnya.
 * - apps.password_expiry_months: 0 = nonaktif (perilaku sebelum fitur ini).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('password_changed_at')->nullable();
            $table->boolean('must_change_password')->default(false);
        });

        DB::table('users')->whereNull('password_changed_at')->update(['password_changed_at' => now()]);

        Schema::table('apps', function (Blueprint $table) {
            $table->unsignedSmallInteger('password_expiry_months')->default(0);
        });
    }

    public function down()
    {
        Schema::table('apps', function (Blueprint $table) {
            $table->dropColumn('password_expiry_months');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['password_changed_at', 'must_change_password']);
        });
    }
};
