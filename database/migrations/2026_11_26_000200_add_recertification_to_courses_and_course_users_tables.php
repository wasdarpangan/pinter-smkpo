<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Courses that must be taken again every N months (main courses only).
 *
 * - courses.recertification_months: null = not required (current behaviour);
 * - courses.recertification_activated_at: when the admin last switched it on;
 * - course_users.recertify_due_at: date from which the certificate of this
 *   enrolment shows "Wajib Diulang", stored once (see Recertification).
 *
 * Nothing is filled here: every existing course stays "not required".
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedSmallInteger('recertification_months')->nullable();
            $table->timestamp('recertification_activated_at')->nullable();
        });

        Schema::table('course_users', function (Blueprint $table) {
            $table->timestamp('recertify_due_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('course_users', function (Blueprint $table) {
            $table->dropColumn('recertify_due_at');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['recertification_months', 'recertification_activated_at']);
        });
    }
};
