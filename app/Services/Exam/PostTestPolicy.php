<?php

namespace App\Services\Exam;

use App\Models\CourseUser;
use App\Models\Quiz;

/**
 * Passing score and retake rules of the Post Test, for every course type.
 *
 * After a failed Post Test the participant may retake it as long as the number
 * of failures (`course_users.not_pass`) is at most the allowed retakes
 * (`course_users.post_test_max_retry`); after that only Pelatihan Ulang (from
 * the Pre Test) is offered. The allowed retakes are copied from the Post Test
 * quiz (`quizzes.max_retry`) when the training or a Pelatihan Ulang starts, so
 * a change by the Admin does not affect a round already in progress.
 */
class PostTestPolicy
{
    public const DEFAULT_MAX_RETRY = 2;

    public const MAX_RETRY_LIMIT = 10;

    /**
     * Scores are sums of 100 / number of questions, so a perfect score can be
     * 99.999...; they are compared at 2 decimals.
     */
    public static function passed($score, $scoreMin): bool
    {
        return round((float) $score, 2) >= (float) $scoreMin;
    }

    public static function quizMaxRetry(?Quiz $quiz): int
    {
        if (!$quiz || is_null($quiz->max_retry)) {
            return self::DEFAULT_MAX_RETRY;
        }

        return max(0, (int) $quiz->max_retry);
    }

    /**
     * Copies the current setting of the course's Post Test to the main
     * enrolment (start of the training or of a Pelatihan Ulang).
     */
    public static function lock(CourseUser $cu): void
    {
        if (!is_null($cu->course_user_id)) {
            return;
        }
        $cu->post_test_max_retry = self::quizMaxRetry(self::postTestQuiz($cu->course_id));
    }

    /**
     * Allowed retakes for this enrolment; enrolments without a locked value
     * use the current setting of the course.
     */
    public static function maxRetry(CourseUser $cu): int
    {
        if (!is_null($cu->post_test_max_retry)) {
            return max(0, (int) $cu->post_test_max_retry);
        }

        return self::quizMaxRetry(self::postTestQuiz($cu->course_id));
    }

    /**
     * A failed Post Test waiting for a retake or restart. "Feedback" is included
     * for enrolments of single-part courses that were sent to the feedback form
     * with a failed Post Test before the passing rule applied to them: they get
     * the same retake/restart choice instead of being stuck.
     */
    public static function failed(CourseUser $cu): bool
    {
        return is_null($cu->course_user_id)
            && in_array($cu->status, ['Selesai Post Test', 'Feedback'], true)
            && $cu->exam_result_post === 'Tidak Lulus';
    }

    public static function mayRetake(CourseUser $cu): bool
    {
        return self::failed($cu) && (int) $cu->not_pass <= self::maxRetry($cu);
    }

    public static function mustRestart(CourseUser $cu): bool
    {
        return self::failed($cu) && (int) $cu->not_pass > self::maxRetry($cu);
    }

    /**
     * Retakes still available after the current failure.
     */
    public static function retakesLeft(CourseUser $cu): int
    {
        return max(0, self::maxRetry($cu) - (int) $cu->not_pass + 1);
    }

    private static function postTestQuiz($courseId): ?Quiz
    {
        return Quiz::where('course_id', $courseId)->where('category', 'Post Test')->whereNull('deleted_at')->first();
    }
}
