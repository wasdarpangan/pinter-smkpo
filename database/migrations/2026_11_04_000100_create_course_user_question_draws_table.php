<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Ramsey\Uuid\Uuid;

class CreateCourseUserQuestionDrawsTable extends Migration
{
    /**
     * How often each question was given to a participant (see
     * App\Services\Exam\QuestionDraw). Filled from the questions already stored
     * in course_user_questions, so attempts made before this change count too.
     */
    public function up()
    {
        Schema::create('course_user_question_draws', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_user_id');
            $table->uuid('question_id');
            $table->integer('times_drawn')->default(0);
            $table->timestamp('last_drawn_at')->nullable();
            $table->timestamps(6);
            $table->unique(['course_user_id', 'question_id']);
            $table->foreign('course_user_id')->references('id')->on('course_users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('question_id')->references('id')->on('questions')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        $now = now()->format('Y-m-d H:i:s.u');
        DB::table('course_user_questions')
            ->whereNotNull('course_user_id')
            ->whereNotNull('question_id')
            ->select('course_user_id', 'question_id', DB::raw('count(*) as times_drawn'), DB::raw('max(created_at) as last_drawn_at'))
            ->groupBy('course_user_id', 'question_id')
            ->orderBy('course_user_id')
            ->orderBy('question_id')
            ->chunk(1000, function ($rows) use ($now) {
                DB::table('course_user_question_draws')->insert($rows->map(fn ($row) => [
                    'id' => Uuid::uuid4()->toString(),
                    'course_user_id' => $row->course_user_id,
                    'question_id' => $row->question_id,
                    'times_drawn' => $row->times_drawn,
                    'last_drawn_at' => $row->last_drawn_at,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down()
    {
        Schema::dropIfExists('course_user_question_draws');
    }
}
