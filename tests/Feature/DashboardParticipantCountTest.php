<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Pembelajaran saya" on the participant dashboard counts main enrolments only,
 * like the dashboard grid and mycourse/index. Enrolling in a "Many" course also
 * creates one course_users row per sub-course (course_user_id = main row).
 *
 * The dashboard uses PostgreSQL-only SQL, so this test only runs on pgsql.
 */
class DashboardParticipantCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Dashboard queries need PostgreSQL.');
        }

        config(['app.env' => 'local']);
    }

    private function participant(): User
    {
        return User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function enrolInManyCourse(User $user, bool $publishSubs): void
    {
        $course = Course::forceCreate(['title' => 'Pelatihan Induk', 'type' => 'Many', 'order' => 1, 'published_at' => now()]);
        $main = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Pembelajaran']);

        foreach ([1, 2] as $order) {
            $sub = Course::forceCreate([
                'title' => 'Sub '.$order,
                'course_id' => $course->id,
                'order' => $order,
                'published_at' => $publishSubs ? now() : null,
            ]);
            CourseUser::forceCreate(['course_id' => $sub->id, 'user_id' => $user->id, 'course_user_id' => $main->id, 'course_order' => $order]);
        }
    }

    private function dashboardHtml(User $user): string
    {
        $response = $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => 'Peserta',
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ])->get('/dashboard');

        $response->assertOk();

        return $response->getContent();
    }

    private function statValue(string $html, string $label): ?string
    {
        preg_match('#'.preg_quote($label, '#').'</span>\s*<span class="dsb-stat__value">(\d+)</span>\s*(?:<span class="dsb-stat__delta">\+(\d+) baru</span>)?#', $html, $m);

        return $m ? $m[1].'|'.($m[2] ?? '0') : null;
    }

    public static function subPublication(): array
    {
        return [
            'sub-courses not published (normal publish flow)' => [false],
            'sub-courses with published_at (legacy data / direct publish)' => [true],
        ];
    }

    /** @dataProvider subPublication */
    #[\PHPUnit\Framework\Attributes\DataProvider('subPublication')]
    public function test_my_courses_counts_main_enrolments_only(bool $publishSubs): void
    {
        $user = $this->participant();
        $this->enrolInManyCourse($user, $publishSubs);

        $html = $this->dashboardHtml($user);

        // Value 1, "+1 baru" (enrolled today).
        $this->assertSame('1|1', $this->statValue($html, 'Pembelajaran saya'));
        // Profile card uses the same number.
        $this->assertMatchesRegularExpression('#<strong>1</strong><span>Pembelajaran</span>#', $html);
    }

    public function test_my_courses_counts_courses_unpublished_after_enrolment(): void
    {
        $user = $this->participant();
        foreach (['Terbit' => now(), 'Tidak lagi terbit' => null] as $title => $published) {
            $course = Course::forceCreate(['title' => $title, 'type' => 'One', 'order' => 1, 'published_at' => $published]);
            CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Pembelajaran']);
        }
        $deleted = Course::forceCreate(['title' => 'Dihapus', 'type' => 'One', 'order' => 1, 'published_at' => now(), 'deleted_at' => now()]);
        CourseUser::forceCreate(['course_id' => $deleted->id, 'user_id' => $user->id, 'status' => 'Pembelajaran']);

        // Same rule as mycourse/index: the unpublished course counts, the deleted one does not.
        $this->assertSame('2|2', $this->statValue($this->dashboardHtml($user), 'Pembelajaran saya'));
    }
}
