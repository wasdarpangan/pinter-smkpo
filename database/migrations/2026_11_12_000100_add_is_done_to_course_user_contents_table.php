<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Status "selesai" per konten pembelajaran peserta, terpisah dari is_view
 * ("pernah dibuka"). Konten yang sudah dibuka sebelum aturan ini berlaku
 * dianggap selesai, sehingga peserta yang sedang belajar tidak terkunci.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('course_user_contents', function (Blueprint $table) {
            $table->boolean('is_done')->default(false);
            $table->timestamp('is_done_at')->nullable();
        });

        DB::table('course_user_contents')
            ->where('is_view', true)
            ->update([
                'is_done' => true,
                'is_done_at' => DB::raw('coalesce(is_view_at, updated_at, created_at)'),
            ]);
    }

    public function down()
    {
        Schema::table('course_user_contents', function (Blueprint $table) {
            $table->dropColumn(['is_done', 'is_done_at']);
        });
    }
};
