<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseUserHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_user_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_user_id')->nullable();
            $table->integer('time_pre')->nullable();
            $table->integer('time_post')->nullable();
            $table->double('score_pre')->nullable();
            $table->double('score_post')->nullable();
            $table->string('exam_result_pre', 50)->nullable();
            $table->string('exam_result_post', 50)->nullable();
            $table->smallInteger('learning_to')->nullable();
            $table->timestamps(6);
            $table->foreign('course_user_id')->references('id')->on('course_users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('course_users', function (Blueprint $table) {
            $table->smallInteger('learning_amount')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('course_user_histories');
    }
}
