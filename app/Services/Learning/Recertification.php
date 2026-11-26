<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\CourseUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Courses that must be taken again every N months ("Wajib diambil ulang").
 *
 * - The date from which a certificate shows "Wajib Diulang" is stored on the
 *   enrolment (course_users.recertify_due_at) when the certificate is issued:
 *   feedback_at + N months.
 * - Switching the setting on backfills certificates issued before that moment
 *   (and those issued while it was off): activation date + N months, so nobody
 *   is "Wajib Diulang" on the day it is switched on.
 * - Changing N later only applies to certificates issued afterwards; stored
 *   dates are never moved. Switching it off hides the badge; the stored dates
 *   stay and apply again if it is switched back on.
 * - Taking the course again creates a new enrolment; the old enrolment,
 *   certificate and number are never changed.
 */
class Recertification
{
    public const MIN_MONTHS = 1;
    public const MAX_MONTHS = 36;

    public const LABEL_DUE = 'Wajib Diulang';
    public const LABEL_DONE = 'Selesai';

    public static function isActive(?Course $course): bool
    {
        return $course !== null
            && is_null($course->course_id)
            && (int) $course->recertification_months >= self::MIN_MONTHS;
    }

    public static function dueDate($from, int $months): Carbon
    {
        return Carbon::parse($from)->addMonthsNoOverflow($months);
    }

    /**
     * Due date of a certificate issued now on this enrolment, or null when the
     * course does not have to be taken again.
     */
    public static function dueOnIssue(CourseUser $cu, $issuedAt): ?Carbon
    {
        if (!is_null($cu->course_user_id)) {
            return null;
        }
        $course = $cu->relationLoaded('course') ? $cu->course : $cu->course()->first();

        return self::isActive($course) ? self::dueDate($issuedAt, (int) $course->recertification_months) : null;
    }

    /**
     * Called after the admin saved the course. $previousMonths is the value
     * before the change (null = was off).
     */
    public static function afterSettingChanged(Course $course, $previousMonths): void
    {
        $active = self::isActive($course);
        $wasActive = (int) $previousMonths >= self::MIN_MONTHS;

        if (!$active) {
            if ($wasActive || $course->recertification_activated_at) {
                $course->forceFill(['recertification_activated_at' => null])->save();
            }
            return;
        }
        if ($wasActive) {
            return;
        }

        $now = Carbon::now();
        $course->forceFill(['recertification_activated_at' => $now])->save();

        CourseUser::where('course_id', $course->id)
            ->whereNull('course_user_id')
            ->whereNull('deleted_at')
            ->where('status', self::LABEL_DONE)
            ->whereNotNull('certificate_number')
            ->whereNull('recertify_due_at')
            ->update(['recertify_due_at' => self::dueDate($now, (int) $course->recertification_months)->format('Y-m-d H:i:s')]);
    }

    /**
     * Recertification state of issued certificates, keyed by enrolment id:
     * - due: show "Wajib Diulang" (setting on, due date reached, and no newer
     *   certificate for the same course);
     * - can_retake: due and no newer enrolment at all (offer "Ambil Ulang").
     *
     * One query for all rows, whatever their number. Rows need id, user_id,
     * course_id, course_user_id, created_at, status, certificate_number,
     * recertify_due_at and the course relation.
     *
     * @return array<string, array{due: bool, can_retake: bool}>
     */
    public static function states(Collection $enrolments): array
    {
        $states = [];
        $candidates = $enrolments->filter(fn ($cu) => is_null($cu->course_user_id)
            && $cu->status === self::LABEL_DONE
            && filled($cu->certificate_number)
            && $cu->recertify_due_at
            && self::isActive($cu->course)
            // Due from the start of the due day (shown as a date, not a time).
            && Carbon::parse($cu->recertify_due_at)->startOfDay()->lessThanOrEqualTo(Carbon::now()));

        foreach ($enrolments as $cu) {
            $states[(string) $cu->id] = ['due' => false, 'can_retake' => false];
        }
        if ($candidates->isEmpty()) {
            return $states;
        }

        $others = CourseUser::whereIn('user_id', $candidates->pluck('user_id')->unique()->values())
            ->whereIn('course_id', $candidates->pluck('course_id')->unique()->values())
            ->whereNull('course_user_id')
            ->whereNull('deleted_at')
            ->get(['id', 'user_id', 'course_id', 'created_at', 'status', 'certificate_number'])
            ->groupBy(fn ($row) => $row->user_id.'|'.$row->course_id);

        foreach ($candidates as $cu) {
            $newer = ($others[$cu->user_id.'|'.$cu->course_id] ?? collect())
                ->filter(fn ($row) => self::isNewer($row, $cu));
            $newerCertified = $newer->contains(fn ($row) => $row->status === self::LABEL_DONE && filled($row->certificate_number));

            $states[(string) $cu->id] = [
                'due' => !$newerCertified,
                'can_retake' => $newer->isEmpty(),
            ];
        }

        return $states;
    }

    public static function state(CourseUser $cu): array
    {
        return self::states(collect([$cu]))[(string) $cu->id];
    }

    /** Latest active main enrolment of the user on the course. */
    public static function latestEnrolment(string $courseId, $userId): ?CourseUser
    {
        return CourseUser::where('course_id', $courseId)->where('user_id', $userId)
            ->whereNull('course_user_id')->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
            ->first();
    }

    private static function isNewer(CourseUser $row, CourseUser $than): bool
    {
        if ((string) $row->id === (string) $than->id) {
            return false;
        }
        $a = Carbon::parse($row->created_at);
        $b = Carbon::parse($than->created_at);

        return $a->greaterThan($b) || ($a->equalTo($b) && strcmp((string) $row->id, (string) $than->id) > 0);
    }
}
