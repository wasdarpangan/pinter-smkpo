<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class KeepTicketsAndDocumentsWhenUserIsDeleted extends Migration
{
    /**
     * Menghapus akun Admin tidak boleh ikut menghapus tiket peserta yang pernah
     * ditanganinya maupun dokumen sharing yang diunggahnya: kolom penangan /
     * pengunggah cukup dikosongkan. Kedua kolom sudah nullable.
     */
    public function up()
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->foreign('admin_id')->references('id')->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('sharing_document', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down()
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->foreign('admin_id')->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('sharing_document', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }
}
