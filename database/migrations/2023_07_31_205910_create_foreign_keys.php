<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateForeignKeys extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // SQLite (tests only) cannot add a foreign key to an existing table; up to
        // Laravel 10 this was silently skipped there. Laravel 11 rebuilds the table
        // instead and fails on the unquoted reserved table name "references", so
        // keep the old SQLite behaviour. Other databases are unaffected.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('courses', function(Blueprint $table) {
            $table->foreign('course_id')->references('id')->on('courses')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('courses', function(Blueprint $table) {
            $table->dropForeign('courses_course_id_foreign');
        });
    }
}
