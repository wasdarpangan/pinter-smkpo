<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use App\Services\Dashboard\DashboardStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Dashboard ordering/counting rules that run on SQLite. The dashboard page
 * itself is not rendered here: its other queries use PostgreSQL-only syntax
 * (see Smoke/PageSmokeTest).
 */
class DashboardStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private DashboardStatistics $statistics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->statistics = app(DashboardStatistics::class);
    }

    private function user(string $name, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => $name,
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function course(string $title, array $attributes = []): Course
    {
        return Course::forceCreate(array_merge([
            'title' => $title,
            'type' => 'One',
            'order' => 1,
            'published_at' => now(),
        ], $attributes));
    }

    private function enrol(User $user, Course $course, array $attributes = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge([
            'course_id' => $course->id,
            'user_id' => $user->id,
            'status' => 'Pembelajaran',
        ], $attributes));
    }

    /** Main enrolment plus one row per sub-course, as CourseController@add does for type "Many". */
    private function enrolMany(User $user, Course $course, array $subs): CourseUser
    {
        $main = $this->enrol($user, $course);
        foreach ($subs as $sub) {
            $this->enrol($user, $sub, ['course_user_id' => $main->id]);
        }
        return $main;
    }

    public function test_popular_courses_are_sorted_by_participants_descending(): void
    {
        $few = $this->course('Sedikit peserta', ['created_at' => now()->subDays(1)]);
        $many = $this->course('Banyak peserta', ['created_at' => now()->subDays(30)]);
        $middle = $this->course('Peserta sedang', ['created_at' => now()->subDays(10)]);

        $users = collect(range(1, 4))->map(fn ($i) => $this->user('Peserta '.$i));
        $users->each(fn ($user) => $this->enrol($user, $many));
        $users->take(2)->each(fn ($user) => $this->enrol($user, $middle));
        $this->enrol($users[0], $few);

        $rows = $this->statistics->popularCourses('All');

        $this->assertSame(['Banyak peserta', 'Peserta sedang', 'Sedikit peserta'], $rows->pluck('title')->all());
        $this->assertSame([4, 2, 1], $rows->pluck('participants')->all());
    }

    public function test_popular_courses_count_main_enrolments_and_skip_hidden_rows(): void
    {
        $many = $this->course('Pelatihan bertingkat', ['type' => 'Many']);
        $subA = $this->course('Sub A', ['course_id' => $many->id]);
        $subB = $this->course('Sub B', ['course_id' => $many->id]);
        $single = $this->course('Pelatihan tunggal');
        $draft = $this->course('Belum terbit', ['published_at' => null]);
        $deleted = $this->course('Sudah dihapus', ['deleted_at' => now()]);

        $a = $this->user('Ani');
        $b = $this->user('Budi');
        $this->enrolMany($a, $many, [$subA, $subB]);
        $this->enrol($a, $single);
        $this->enrol($b, $single);
        $this->enrol($b, $many, ['deleted_at' => now()]);
        $this->enrol($a, $draft);
        $this->enrol($b, $draft);
        $this->enrol($a, $deleted);

        $rows = $this->statistics->popularCourses('All');

        // Sub-courses never appear and their rows do not inflate the parent.
        $this->assertSame(['Pelatihan tunggal', 'Pelatihan bertingkat'], $rows->pluck('title')->all());
        $this->assertSame([2, 1], $rows->pluck('participants')->all());
    }

    public function test_popular_courses_follow_the_year_filter_on_course_creation(): void
    {
        $old = $this->course('Pelatihan 2024', ['created_at' => Carbon::create(2024, 12, 31, 23, 59, 59)]);
        $new = $this->course('Pelatihan 2025', ['created_at' => Carbon::create(2025, 1, 1, 0, 0, 0)]);
        $u1 = $this->user('Satu');
        $u2 = $this->user('Dua');
        $this->enrol($u1, $old);
        $this->enrol($u2, $old);
        $this->enrol($u1, $new);

        $this->assertSame(['Pelatihan 2024'], $this->statistics->popularCourses('2024')->pluck('title')->all());
        $this->assertSame(['Pelatihan 2025'], $this->statistics->popularCourses('2025')->pluck('title')->all());
        $this->assertSame(['Pelatihan 2024', 'Pelatihan 2025'], $this->statistics->popularCourses('All')->pluck('title')->all());
        // Unknown values match nothing (same as the previous to_char(...) = ? filter).
        $this->assertTrue($this->statistics->popularCourses('abc')->isEmpty());
        $this->assertTrue($this->statistics->popularCourses("2024' or '1'='1")->isEmpty());
        $this->assertTrue($this->statistics->popularCourses('0000')->isEmpty());
    }

    public function test_popular_courses_are_limited(): void
    {
        $user = $this->user('Peserta');
        foreach (range(1, 7) as $i) {
            $this->enrol($user, $this->course('Pelatihan '.$i));
        }

        $this->assertCount(5, $this->statistics->popularCourses('All'));
        $this->assertCount(3, $this->statistics->popularCourses('All', 3));
    }

    public function test_popular_users_are_sorted_by_courses_followed_descending(): void
    {
        $courses = collect(range(1, 3))->map(fn ($i) => $this->course('Pelatihan '.$i));
        $many = $this->course('Pelatihan bertingkat', ['type' => 'Many']);
        $subs = [$this->course('Sub A', ['course_id' => $many->id]), $this->course('Sub B', ['course_id' => $many->id])];

        $one = $this->user('Citra');
        $two = $this->user('Dewi');
        $three = $this->user('Eka');

        $this->enrol($one, $courses[0], ['feedback' => 'Bagus', 'feedback_at' => now()]);
        // One "Many" course = 1 course, not 3.
        $this->enrolMany($two, $many, $subs);
        $this->enrol($two, $courses[0], ['feedback' => 'Bagus', 'feedback_at' => now()]);
        $courses->each(fn ($course) => $this->enrol($three, $course));

        $rows = $this->statistics->popularUsers();

        $this->assertSame(['Eka', 'Dewi', 'Citra'], $rows->pluck('name')->all());
        $this->assertSame([3, 2, 1], $rows->pluck('courses')->all());
        $this->assertSame([0, 1, 1], $rows->pluck('reviews')->all());
    }

    public function test_popular_users_skip_deleted_users_and_enrolments(): void
    {
        $course = $this->course('Pelatihan');
        $other = $this->course('Pelatihan lain');
        $gone = $this->user('Pengguna dihapus', ['deleted_at' => now()]);
        $active = $this->user('Pengguna aktif');

        $this->enrol($gone, $course);
        $this->enrol($gone, $other);
        $this->enrol($active, $course);
        $this->enrol($active, $other, ['deleted_at' => now()]);

        $rows = $this->statistics->popularUsers();

        $this->assertSame(['Pengguna aktif'], $rows->pluck('name')->all());
        $this->assertSame([1], $rows->pluck('courses')->all());
    }

    public function test_year_options_come_from_course_creation_years(): void
    {
        $this->course('Pelatihan 2024', ['created_at' => Carbon::create(2024, 6, 1)]);
        $this->course('Pelatihan 2026 a', ['created_at' => Carbon::create(2026, 1, 1)]);
        $this->course('Pelatihan 2026 b', ['created_at' => Carbon::create(2026, 12, 31, 23, 59, 59)]);
        $main = $this->course('Draft 2023', ['created_at' => Carbon::create(2023, 1, 1), 'published_at' => null]);
        $this->course('Dihapus 2022', ['created_at' => Carbon::create(2022, 1, 1), 'deleted_at' => now()]);
        $this->course('Sub 2021', ['created_at' => Carbon::create(2021, 1, 1), 'course_id' => $main->id]);
        // An enrolment year without courses created that year must not be offered.
        $this->enrol($this->user('Peserta'), $main, ['created_at' => Carbon::create(2025, 3, 1)]);

        $this->assertSame(['2024', '2026'], $this->statistics->courseYears());
    }

    public function test_effectiveness_courses_follow_the_year_filter(): void
    {
        $this->course('Pelatihan 2024', ['created_at' => Carbon::create(2024, 12, 31, 23, 59, 59)]);
        $this->course('Pelatihan 2025', ['created_at' => Carbon::create(2025, 1, 1)]);
        $main = $this->course('Pelatihan bertingkat 2025', ['created_at' => Carbon::create(2025, 5, 1), 'type' => 'Many']);
        $this->course('Sub 2025', ['created_at' => Carbon::create(2025, 5, 1), 'course_id' => $main->id]);
        $this->course('Draft 2025', ['created_at' => Carbon::create(2025, 5, 1), 'published_at' => null]);

        $titles = fn ($year) => $this->statistics->effectivenessCourses($year)->pluck('title')->sort()->values()->all();

        $this->assertSame(['Pelatihan 2024', 'Pelatihan 2025', 'Pelatihan bertingkat 2025'], $titles('All'));
        $this->assertSame(['Pelatihan 2025', 'Pelatihan bertingkat 2025'], $titles('2025'));
        $this->assertSame(['Pelatihan 2024'], $titles('2024'));
        $this->assertSame([], $titles('abc'));
    }

    private function asParticipant(User $user)
    {
        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => 'Peserta',
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ]);
    }

    public function test_profile_course_count_matches_the_list(): void
    {
        $user = $this->user('Rina');
        $many = $this->course('Pelatihan bertingkat', ['type' => 'Many']);
        $subs = [$this->course('Sub A', ['course_id' => $many->id]), $this->course('Sub B', ['course_id' => $many->id])];
        $this->enrolMany($user, $many, $subs);
        $this->enrol($user, $this->course('Pelatihan tunggal'));
        $this->enrol($user, $this->course('Sudah tidak terbit', ['published_at' => null]));
        $this->enrol($user, $this->course('Sudah dihapus', ['deleted_at' => now()]));

        $response = $this->asParticipant($user)->get('/profile/index');

        $response->assertOk();
        $html = $response->getContent();
        // Same rule as mycourse/index: main enrolments, course not deleted (published or not).
        $this->assertStringContainsString('Pelatihan Saya (3)', $html);
        $this->assertSame(3, substr_count($html, 'class="dsb-course__title"'));
        $this->assertStringNotContainsString('Sub A', $html);
        $this->assertStringNotContainsString('Sudah dihapus', $html);
        $this->assertStringContainsString('Sudah tidak terbit', $html);
        $this->assertSame(1, substr_count($html, 'Tidak lagi diterbitkan</span>'));
    }

    public function test_profile_cards_show_real_rating_and_participants(): void
    {
        $user = $this->user('Rina');
        $rated = $this->course('Pelatihan dinilai');
        $plain = $this->course('Pelatihan tanpa ulasan');
        $this->enrol($user, $rated, ['feedback' => 'Bagus', 'feedback_at' => now(), 'rating' => 4]);
        $this->enrol($this->user('Budi'), $rated, ['feedback' => 'Cukup', 'feedback_at' => now(), 'rating' => 3]);
        $this->enrol($this->user('Citra'), $rated);
        $this->enrol($user, $plain);

        $html = $this->asParticipant($user)->get('/profile/index')->assertOk()->getContent();

        // Average of the feedback ratings, not a random number; no badge without reviews.
        $this->assertSame(1, preg_match_all('#<i class="uil uil-star" aria-hidden="true"></i>\s*<span class="sr-only">Rating</span>\s*([\d.]+)#', $html, $m));
        $this->assertSame(['3.50'], $m[1]);
        $this->assertStringContainsString('3 Pengguna', $html);
        $this->assertStringContainsString('1 Pengguna', $html);
        $this->assertStringNotContainsString('0 Pengguna', $html);
    }

    public function test_my_course_list_marks_unpublished_courses(): void
    {
        $user = $this->user('Rina');
        $this->enrol($user, $this->course('Pelatihan aktif'));
        $hidden = $this->enrol($user, $this->course('Sudah tidak terbit', ['published_at' => null]));

        $html = $this->asParticipant($user)->get('/mycourse/index')->assertOk()->getContent();

        $this->assertStringContainsString('Pelatihan aktif', $html);
        $this->assertStringContainsString('Sudah tidak terbit', $html);
        $this->assertSame(1, substr_count($html, 'Tidak lagi diterbitkan</span>'));
        // Still reachable: the card keeps its link to continue learning.
        $this->assertStringContainsString('mycourse/start?id='.$hidden->id, $html);
    }
}
