<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumn2ToTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('course_users', function (Blueprint $table) {
            $table->uuid('course_user_id')->nullable();
            $table->string('status_learn', 50)->nullable();
            $table->string('status_exam', 50)->nullable();
            $table->double('score_pre')->nullable();
            $table->double('score_post')->nullable();
            $table->double('score_quiz')->nullable();
            $table->boolean('certificate')->nullable()->default(false);
            $table->foreign('course_user_id')->references('id')->on('course_users')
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
        Schema::table('course_users', function (Blueprint $table) {
            //
        });
    }
}
