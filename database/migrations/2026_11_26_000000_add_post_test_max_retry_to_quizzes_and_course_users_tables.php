<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Maximum number of Post Test retakes after a failed Post Test, set per
 * training on its Post Test quiz (0 = no retake: a failed Post Test leads
 * straight to Pelatihan Ulang).
 *
 * The value is copied to the main enrolment when the training starts and when
 * a Pelatihan Ulang starts, so a change by the Admin only applies to the next
 * round. Existing Post Test quizzes and main enrolments get the default (2).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_retry')->nullable();
        });
        Schema::table('course_users', function (Blueprint $table) {
            $table->unsignedSmallInteger('post_test_max_retry')->nullable();
        });

        DB::table('quizzes')->where('category', 'Post Test')->update(['max_retry' => 2]);
        DB::table('course_users')->whereNull('course_user_id')->update(['post_test_max_retry' => 2]);
    }

    public function down()
    {
        Schema::table('course_users', function (Blueprint $table) {
            $table->dropColumn('post_test_max_retry');
        });
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('max_retry');
        });
    }
};
