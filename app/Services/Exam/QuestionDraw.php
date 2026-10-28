<?php

namespace App\Services\Exam;

use App\Models\CourseUser;
use App\Models\CourseUserQuestion;
use App\Models\CourseUserQuestionDraw;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Picks the questions of one attempt (Pre Test, Kuis, Post Test) for a participant.
 *
 * - The questions are drawn once per attempt and stored in course_user_questions;
 *   reloading the page shows the same questions in the same order.
 * - Concurrent requests (double click, two tabs) cannot draw twice: the
 *   course_users row is locked while drawing and the unique indexes on
 *   course_user_questions reject a second set.
 * - Within an attempt a question appears at most once. Across attempts of the
 *   same participant (Pre Test vs Post Test, Post Test ulang, pelatihan ulang)
 *   questions given less often come first; when the pool is too small, the
 *   least-seen questions are reused. Questions with the same text and
 *   options count as one question.
 */
class QuestionDraw
{
    /**
     * Returns false when the course has no questions for this quiz.
     */
    public static function ensure(CourseUser $courseUser, Quiz $quiz, string $poolCourseId, $actorId): bool
    {
        if (static::drawn($courseUser, $quiz)) {
            return true;
        }

        try {
            return DB::transaction(function () use ($courseUser, $quiz, $poolCourseId, $actorId) {
                CourseUser::whereKey($courseUser->id)->lockForUpdate()->first();
                if (static::drawn($courseUser, $quiz)) {
                    return true;
                }

                $questions = static::pick($courseUser, $poolCourseId, $quiz->total_soal);
                if (count($questions) == 0) {
                    return false;
                }

                $now = now();
                foreach ($questions as $key => $question) {
                    CourseUserQuestion::create([
                        'course_user_id' => $courseUser->id,
                        'quiz_id' => $quiz->id,
                        'question_id' => $question->id,
                        'category' => $quiz->category,
                        'order' => $key+1,
                        'question_label' => $question->label,
                        'answers' => $question->answers,
                        'correct_answer' => $question->correct_answer,
                        'poin' => 0,
                        'created_by' => $actorId,
                    ]);

                    $seen = CourseUserQuestionDraw::where('course_user_id', $courseUser->id)->where('question_id', $question->id)->first();
                    if ($seen) {
                        $seen->times_drawn = $seen->times_drawn + 1;
                        $seen->last_drawn_at = $now;
                        $seen->save();
                    } else {
                        CourseUserQuestionDraw::create([
                            'course_user_id' => $courseUser->id,
                            'question_id' => $question->id,
                            'times_drawn' => 1,
                            'last_drawn_at' => $now,
                        ]);
                    }
                }

                return true;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Another request stored this attempt's questions first.
            return static::drawn($courseUser, $quiz);
        }
    }

    /**
     * Least-seen questions first, in random order. Questions with the same
     * text and options (Question::questionKey) count as one question: at most
     * one of them per attempt, and seeing one counts as seeing all of them,
     * including questions that were deleted (and perhaps uploaded again) since.
     */
    private static function pick(CourseUser $courseUser, string $poolCourseId, $total): array
    {
        $limit = is_null($total) || (int) $total < 0 ? PHP_INT_MAX : (int) $total;

        $candidates = Question::where('course_id', $poolCourseId)->whereNull('deleted_at')->get()->all();

        $seen = [];
        $history = CourseUserQuestionDraw::from('course_user_question_draws as d')
            ->join('questions as q', 'q.id', '=', 'd.question_id')
            ->where('d.course_user_id', $courseUser->id)
            ->get(['q.label', 'q.answers', 'd.times_drawn']);
        foreach ($history as $row) {
            $key = Question::questionKey($row->label, $row->answers);
            $seen[$key] = ($seen[$key] ?? 0) + (int) $row->times_drawn;
        }

        $keys = [];
        foreach ($candidates as $question) {
            $keys[$question->id] = Question::questionKey($question->label, $question->answers);
        }

        shuffle($candidates);
        usort($candidates, function ($a, $b) use ($seen, $keys) {
            return ($seen[$keys[$a->id]] ?? 0) <=> ($seen[$keys[$b->id]] ?? 0);
        });

        $picked = [];
        $taken = [];
        foreach ($candidates as $question) {
            if (count($picked) >= $limit) {
                break;
            }
            if (isset($taken[$keys[$question->id]])) {
                continue;
            }
            $taken[$keys[$question->id]] = true;
            $picked[] = $question;
        }

        return $picked;
    }

    private static function drawn(CourseUser $courseUser, Quiz $quiz): bool
    {
        return CourseUserQuestion::where('course_user_id', $courseUser->id)->where('quiz_id', $quiz->id)->exists();
    }
}
