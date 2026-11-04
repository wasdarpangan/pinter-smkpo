<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Durasi materi video dalam detik, dibaca server dari file saat upload (atau
 * lewat `php artisan content:video-duration` untuk video lama). Dipakai aturan
 * "video selesai": halaman video harus terbuka minimal 90% dari durasi ini.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->integer('duration_video')->nullable();
        });
        Schema::table('course_user_contents', function (Blueprint $table) {
            $table->integer('duration_video')->nullable();
        });
    }

    public function down()
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropColumn('duration_video');
        });
        Schema::table('course_user_contents', function (Blueprint $table) {
            $table->dropColumn('duration_video');
        });
    }
};
