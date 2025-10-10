<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseUserQuestionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_user_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_user_id')->nullable();
            $table->uuid('quiz_id')->nullable();
            $table->uuid('question_id')->nullable();
            $table->string('category', 50)->nullable();
            $table->smallInteger('order')->nullable();
            $table->text('question_label')->nullable();
            $table->jsonb('answers')->nullable();
            $table->integer('correct_answer')->nullable();
            $table->double('poin')->default(0);
            $table->uuid('created_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps(6);
            $table->foreign('course_user_id')->references('id')->on('course_users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('quiz_id')->references('id')->on('quizzes')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('question_id')->references('id')->on('questions')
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
        Schema::dropIfExists('course_user_questions');
    }
}
