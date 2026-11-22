<?php

namespace App\Services\Learning;

use App\Models\Content;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use Illuminate\Support\Collection;

/**
 * Server-side rules that keep participants from skipping learning materials.
 *
 * - A content can be opened once every content before it in the same
 *   (sub)course is done; contents already done can always be opened again.
 * - A content is done when: video played to >= 90% in the player AND its page
 *   open for at least 90% of the video duration read from the file; iframe open
 *   for at least duration_iframe seconds (both times checked here against the
 *   moment the content was first opened); document confirmed with
 *   "Tandai selesai & lanjut".
 * - The quiz of a sub-course, the next sub-course and the Post Test need every
 *   content before them to be done.
 *
 * Contents opened before these rules existed were marked done by the migration
 * that added is_done, so participants already learning are not locked out.
 */
class LearningGate
{
    /** Sub-course statuses after its learning part is finished. */
    public const FINISHED_LECTURE = ['Pembelajaran Selesai', 'Selesai Kuis'];

    /** Share of a video that has to be played. */
    public const VIDEO_DONE_RATIO = 0.9;

    /** Seconds of clock difference accepted for the minimum open time. */
    private const TIME_TOLERANCE = 3;

    /** Contents of a (sub)course in learning order; removed contents are left out. */
    public function contents(CourseUser $lecture): Collection
    {
        return CourseUserContent::where('course_user_id', $lecture->id)
            ->whereNull('deleted_at')
            ->orderBy('order')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** First content that is not done yet. */
    public function firstOpen(Collection $contents): ?CourseUserContent
    {
        return $contents->first(fn ($content) => !$content->is_done);
    }

    /** Every content before $item is done ($item itself may still be open). */
    public function canOpen(Collection $contents, CourseUserContent $item): bool
    {
        foreach ($contents as $content) {
            if ((string) $content->id === (string) $item->id) {
                return true;
            }
            if (!$content->is_done) {
                return false;
            }
        }

        return false;
    }

    public function allDone(Collection $contents): bool
    {
        return $contents->every(fn ($content) => (bool) $content->is_done);
    }

    /**
     * Every content of the (sub)course is done. Before the participant opened it
     * the per-participant rows do not exist yet: done only without contents.
     */
    public function lectureDone(CourseUser $lecture): bool
    {
        $contents = $this->contents($lecture);
        if ($contents->isEmpty()) {
            $hasRows = CourseUserContent::where('course_user_id', $lecture->id)->exists();

            return $hasRows || !Content::where('course_id', $lecture->course_id)->whereNull('deleted_at')->exists();
        }

        return $this->allDone($contents);
    }

    /** No sub-course other than $except is still before the end of its learning part. */
    public function otherLecturesFinished(CourseUser $cu, ?CourseUser $except = null): bool
    {
        return !CourseUser::where('course_user_id', $cu->id)
            ->whereNull('deleted_at')
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
            ->where(fn ($query) => $query->whereNull('status')->orWhereNotIn('status', self::FINISHED_LECTURE))
            ->exists();
    }

    /**
     * Seconds the content has to stay open before it may be marked done:
     * iframe = duration_iframe; video = 90% of the duration read from the file
     * on the server (seeking is allowed, but does not shorten this time).
     * 0 when there is no time rule (documents, video without a known duration).
     */
    public function requiredSeconds(CourseUserContent $item): int
    {
        if ($item->type === 'iframe') {
            return max(0, (int) $item->duration_iframe);
        }
        if ($item->type === 'video') {
            return max(0, (int) ceil(((int) $item->duration_video) * self::VIDEO_DONE_RATIO));
        }

        return 0;
    }

    /** Seconds still to wait since the content was first opened (0 = may finish). */
    public function remainingSeconds(CourseUserContent $item): int
    {
        $required = $this->requiredSeconds($item);
        if ($required <= 0 || $item->is_done) {
            return 0;
        }
        $openedAt = $item->is_view_at ? strtotime((string) $item->is_view_at) : null;
        if (!$openedAt) {
            return $required;
        }

        return max(0, $required - self::TIME_TOLERANCE - (time() - $openedAt));
    }

    /**
     * Whether the content may be marked done now.
     *
     * @return array{ok: bool, remaining: int, message: ?string}
     */
    public function completionCheck(CourseUserContent $item): array
    {
        if (!$item->is_view) {
            return ['ok' => false, 'remaining' => 0, 'message' => 'Buka materi ini terlebih dahulu.'];
        }
        $remaining = $this->remainingSeconds($item);
        if ($remaining > 0) {
            return ['ok' => false, 'remaining' => $remaining, 'message' => 'Materi ini dapat diselesaikan setelah '.self::formatSeconds($remaining).' lagi.'];
        }

        return ['ok' => true, 'remaining' => 0, 'message' => null];
    }

    public function markDone(CourseUserContent $item): void
    {
        if (!$item->is_done) {
            $item->is_done = true;
            $item->is_done_at = date('Y-m-d H:i:s');
            $item->save();
        }
    }

    /**
     * Progress of the whole training: contents done / all contents, over every
     * sub-course (contents of sub-courses not opened yet are counted from the
     * course setup).
     *
     * @return array{done: int, total: int, percent: int}
     */
    public function progress(CourseUser $cu): array
    {
        $lectures = ($cu->course && $cu->course->type == 'One')
            ? collect([$cu])
            : CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->get();

        $done = 0;
        $total = 0;
        foreach ($lectures as $lecture) {
            $rows = CourseUserContent::where('course_user_id', $lecture->id)->whereNull('deleted_at');
            $count = (clone $rows)->count();
            if ($count > 0 || CourseUserContent::where('course_user_id', $lecture->id)->exists()) {
                $total += $count;
                $done += (clone $rows)->where('is_done', true)->count();
            } else {
                $total += Content::where('course_id', $lecture->course_id)->whereNull('deleted_at')->count();
            }
        }

        return [
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) floor($done * 100 / $total) : 0,
        ];
    }

    /**
     * progress() for several enrolments at once, with a fixed number of queries
     * (for lists such as "Pelatihan Saya"). Same rules and numbers as progress().
     * Each enrolment needs its "course" relation loaded.
     *
     * @param  iterable<CourseUser>  $enrolments
     * @return array<string, array{done: int, total: int, percent: int}>  keyed by enrolment id
     */
    public function progressMany(iterable $enrolments): array
    {
        $enrolments = collect($enrolments);
        if ($enrolments->isEmpty()) {
            return [];
        }

        // Lectures of every enrolment: itself for type One, its sub-course rows otherwise.
        $many = $enrolments->filter(fn ($cu) => !($cu->course && $cu->course->type == 'One'));
        $children = $many->isEmpty() ? collect() : CourseUser::whereIn('course_user_id', $many->pluck('id'))
            ->whereNull('deleted_at')->get(['id', 'course_id', 'course_user_id'])->groupBy('course_user_id');
        $lectures = [];
        foreach ($enrolments as $cu) {
            $lectures[$cu->id] = ($cu->course && $cu->course->type == 'One')
                ? collect([$cu])
                : ($children->get($cu->id) ?? collect());
        }
        $lectureIds = collect($lectures)->flatten(1)->pluck('id')->unique()->values();

        // Content rows per lecture: active, done, and whether any row exists (deleted included).
        $rows = $lectureIds->isEmpty() ? collect() : CourseUserContent::whereIn('course_user_id', $lectureIds)
            ->groupBy('course_user_id')
            ->selectRaw('course_user_id, count(*) as any_rows,'
                .' sum(case when deleted_at is null then 1 else 0 end) as active_rows,'
                .' sum(case when deleted_at is null and is_done = ? then 1 else 0 end) as done_rows', [true])
            ->get()->keyBy('course_user_id');

        // Course setup, for lectures that have not been opened yet.
        $courseIds = collect($lectures)->flatten(1)->filter(fn ($l) => !$rows->has($l->id))->pluck('course_id')->unique()->values();
        $setup = $courseIds->isEmpty() ? collect() : Content::whereIn('course_id', $courseIds)->whereNull('deleted_at')
            ->groupBy('course_id')->selectRaw('course_id, count(*) as total')->pluck('total', 'course_id');

        $result = [];
        foreach ($lectures as $id => $list) {
            $done = 0;
            $total = 0;
            foreach ($list as $lecture) {
                if ($rows->has($lecture->id)) {
                    $total += (int) $rows[$lecture->id]->active_rows;
                    $done += (int) $rows[$lecture->id]->done_rows;
                } else {
                    $total += (int) ($setup[$lecture->course_id] ?? 0);
                }
            }
            $result[$id] = [
                'done' => $done,
                'total' => $total,
                'percent' => $total > 0 ? (int) floor($done * 100 / $total) : 0,
            ];
        }

        return $result;
    }

    public static function formatSeconds(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return $minutes > 0 ? sprintf('%d menit %d detik', $minutes, $rest) : sprintf('%d detik', $rest);
    }
}
