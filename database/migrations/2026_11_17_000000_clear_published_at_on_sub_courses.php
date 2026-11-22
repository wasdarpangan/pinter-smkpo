<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Hanya pelatihan induk yang diterbitkan; sub pembelajaran (courses.course_id
 * terisi) mengikuti status induknya. Publish/batal publish sub pembelajaran
 * kini ditolak, dan migration ini mengosongkan published_at sub pembelajaran
 * dari data lama. published_at pelatihan induk tidak diubah. Aman dijalankan
 * pada data yang sudah bersih (tidak ada baris yang berubah).
 *
 * Tidak dapat dibatalkan: lakukan backup database sebelum deploy.
 */
return new class extends Migration
{
    public function up()
    {
        $cleared = DB::table('courses')
            ->whereNotNull('course_id')
            ->whereNotNull('published_at')
            ->update(['published_at' => null]);

        Log::info('Cleared published_at on sub-courses', ['rows' => $cleared]);
    }

    public function down()
    {
        // published_at sub pembelajaran yang sudah dikosongkan tidak dapat dikembalikan.
    }
};
