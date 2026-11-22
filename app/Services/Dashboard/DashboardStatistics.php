<?php

namespace App\Services\Dashboard;

use App\Models\Course;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard queries that do not depend on PostgreSQL-only syntax, so their
 * ordering and counting rules can be tested on SQLite.
 *
 * Counting rule shared by every method: only main enrolments are counted
 * (course_users.course_user_id is null). A "Many" course creates one main row
 * plus one row per sub-course; the sub-course rows belong to the main row and
 * must not be counted again. Only main courses that are published and not
 * deleted are included, the same as the catalogue.
 */
class DashboardStatistics
{
    /**
     * Courses with the most participants (desc), optionally limited to courses
     * created in $year. $year 'All' (or null) means every year; any other value
     * that is not a 4-digit year matches nothing, as before.
     *
     * Each row: id, title, category, participants.
     */
    public function popularCourses(?string $year = 'All', int $limit = 5): Collection
    {
        return $this->mainEnrolments()
            ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
            ->when($year !== null && $year !== 'All', function (Builder $query) use ($year) {
                $this->whereCreatedInYear($query, 'c.created_at', $year);
            })
            ->selectRaw('c.id, c.title, r.label as category, count(distinct cu.user_id) as participants')
            ->groupBy('c.id', 'c.title', 'r.label')
            ->orderByDesc('participants')
            ->orderBy('c.title')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $row->participants = (int) $row->participants;
                return $row;
            });
    }

    /**
     * Users following the most courses (desc). Deleted users are skipped.
     *
     * Each row: id, name, position, profile_photo_path, courses, reviews.
     */
    public function popularUsers(int $limit = 5): Collection
    {
        return $this->mainEnrolments()
            ->join('users as u', 'u.id', '=', 'cu.user_id')
            ->whereNull('u.deleted_at')
            ->selectRaw('u.id, u.name, u.position, u.profile_photo_path, count(distinct cu.course_id) as courses, '
                .'count(distinct case when cu.feedback is not null then cu.course_id end) as reviews')
            ->groupBy('u.id', 'u.name', 'u.position', 'u.profile_photo_path')
            ->orderByDesc('courses')
            ->orderBy('u.name')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $row->courses = (int) $row->courses;
                $row->reviews = (int) $row->reviews;
                return $row;
            });
    }

    /**
     * Years offered by the admin year filter: creation years of published,
     * not deleted main courses (ascending). The filter is applied to the same
     * column, so every year listed has at least one course.
     *
     * @return string[]
     */
    public function courseYears(): array
    {
        return DB::table('courses')
            ->whereNull('deleted_at')
            ->whereNotNull('published_at')
            ->whereNull('course_id')
            ->whereNotNull('created_at')
            ->pluck('created_at')
            ->map(fn ($date) => Carbon::parse($date)->format('Y'))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Published, not deleted main courses for the effectiveness table, limited
     * to courses created in $year (same rule as popularCourses).
     */
    public function effectivenessCourses(?string $year = 'All'): \Illuminate\Database\Eloquent\Collection
    {
        return Course::query()
            ->whereNull('deleted_at')
            ->whereNotNull('published_at')
            ->whereNull('course_id')
            ->when($year !== null && $year !== 'All', function ($query) use ($year) {
                $this->whereCreatedInYear($query, 'created_at', $year);
            })
            ->get();
    }

    private function mainEnrolments(): Builder
    {
        return DB::table('course_users as cu')
            ->join('courses as c', 'c.id', '=', 'cu.course_id')
            ->whereNull('cu.deleted_at')
            ->whereNull('cu.course_user_id')
            ->whereNull('c.deleted_at')
            ->whereNotNull('c.published_at')
            ->whereNull('c.course_id');
    }

    /**
     * Range on the column (bound values), equal to to_char(column, 'YYYY') = $year.
     *
     * @param Builder|\Illuminate\Database\Eloquent\Builder $query
     */
    private function whereCreatedInYear($query, string $column, string $year): void
    {
        // Year 0000 is not a valid PostgreSQL timestamp; nothing older than 1000 exists here.
        if (!preg_match('/^[1-9]\d{3}$/', $year) || (int) $year > 9998) {
            $query->whereRaw('1 = 0');
            return;
        }
        $query->where($column, '>=', $year.'-01-01 00:00:00')
            ->where($column, '<', ((int) $year + 1).'-01-01 00:00:00');
    }
}
