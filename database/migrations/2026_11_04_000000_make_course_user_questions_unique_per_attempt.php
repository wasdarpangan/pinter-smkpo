<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MakeCourseUserQuestionsUniquePerAttempt extends Migration
{
    /**
     * Two requests opening the same Pre Test/Kuis/Post Test at once could each
     * store a full set of questions, so an attempt held the same question twice
     * and duplicate numbers. The unique indexes below stop that; existing
     * attempts are repaired first:
     *
     * - per (course_user_id, quiz_id, question_id) one row is kept: the answered
     *   one, otherwise the oldest;
     * - an attempt without any answer keeps only the first total_soal questions;
     * - the remaining rows are renumbered 1..n in their previous order.
     *
     * Points (poin) and the scores on course_users are not recalculated.
     * Removed rows cannot be restored by down(): back up the database first.
     */
    public function up()
    {
        $groups = DB::table('course_user_questions')
            ->select('course_user_id', 'quiz_id')
            ->groupBy('course_user_id', 'quiz_id')
            ->havingRaw('count(*) > count(distinct question_id) or count(*) > count(distinct "order")')
            ->get();

        foreach ($groups as $group) {
            DB::transaction(function () use ($group) {
                $rows = DB::table('course_user_questions')
                    ->where('course_user_id', $group->course_user_id)
                    ->where('quiz_id', $group->quiz_id)
                    ->orderByRaw('case when user_answer is null then 1 else 0 end')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get();

                $kept = [];
                $removed = [];
                foreach ($rows as $row) {
                    if (!is_null($row->question_id) && isset($kept[$row->question_id])) {
                        $removed[] = $row->id;
                    } else {
                        $kept[$row->question_id ?? $row->id] = $row;
                    }
                }
                if ($removed) {
                    DB::table('course_user_questions')->whereIn('id', $removed)->delete();
                }

                $kept = array_values($kept);
                usort($kept, function ($a, $b) {
                    return [(int) $a->order, (string) $a->created_at, $a->id] <=> [(int) $b->order, (string) $b->created_at, $b->id];
                });
                // Not answered yet: keep only as many questions as the quiz asks for.
                $answered = collect($kept)->contains(fn ($row) => !is_null($row->user_answer));
                $total = (int) DB::table('quizzes')->where('id', $group->quiz_id)->value('total_soal');
                if (!$answered && $total > 0 && count($kept) > $total) {
                    DB::table('course_user_questions')->whereIn('id', collect(array_slice($kept, $total))->pluck('id')->all())->delete();
                    $kept = array_slice($kept, 0, $total);
                }

                foreach ($kept as $index => $row) {
                    if ((int) $row->order !== $index + 1) {
                        DB::table('course_user_questions')->where('id', $row->id)->update(['order' => $index + 1]);
                    }
                }
            });
        }

        if (count($groups) > 0) {
            Log::info('course_user_questions: repaired attempts with duplicate questions', [
                'attempts' => $groups->map(fn ($group) => $group->course_user_id.'/'.$group->quiz_id)->all(),
            ]);
        }

        Schema::table('course_user_questions', function (Blueprint $table) {
            $table->unique(['course_user_id', 'quiz_id', 'question_id'], 'course_user_questions_attempt_question_unique');
            $table->unique(['course_user_id', 'quiz_id', 'order'], 'course_user_questions_attempt_order_unique');
        });
    }

    public function down()
    {
        Schema::table('course_user_questions', function (Blueprint $table) {
            $table->dropUnique('course_user_questions_attempt_question_unique');
            $table->dropUnique('course_user_questions_attempt_order_unique');
        });
    }
}
