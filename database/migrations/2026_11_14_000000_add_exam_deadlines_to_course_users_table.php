<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Server-side end time of each exam attempt (Pre Test, Post Test, Kuis). The
 * remaining time is computed from it instead of trusting the browser.
 *
 * Exams already in progress keep the time they had left: the deadline is set
 * the next time the participant opens or works on the exam (now + time_*),
 * so no data change is needed here.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('course_users', function (Blueprint $table) {
            $table->timestamp('pre_deadline_at')->nullable();
            $table->timestamp('post_deadline_at')->nullable();
            $table->timestamp('quiz_deadline_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('course_users', function (Blueprint $table) {
            $table->dropColumn(['pre_deadline_at', 'post_deadline_at', 'quiz_deadline_at']);
        });
    }
};
