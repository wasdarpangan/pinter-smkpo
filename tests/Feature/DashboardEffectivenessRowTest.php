<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rows of the "Efektivitas pembelajaran" table on the admin dashboard, rendered
 * from real data (SQLite and PostgreSQL). Missing values are explained in
 * visible text, never shown as 0.
 */
class DashboardEffectivenessRowTest extends TestCase
{
    use RefreshDatabase;

    // Visible text uses a non-breaking hyphen so it never wraps mid-word.
    private const NO_PAIR = 'Belum ada peserta dengan nilai pre&#8209;test dan post&#8209;test';
    private const NO_SCORE = 'Belum ada nilai pre&#8209;test maupun post&#8209;test';

    private function course(array $rows): Course
    {
        $course = Course::forceCreate(['title' => 'Kursus Efektivitas', 'order' => 1]);
        foreach ($rows as [$pre, $post]) {
            $user = User::factory()->create(['phone_number' => '08'.random_int(1000000000, 9999999999)]);
            CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai',
                'score_pre' => $pre, 'score_post' => $post]);
        }

        return $course;
    }

    private function render(array $rows): string
    {
        $course = $this->course($rows);
        $html = view('partials.dashboard.effectiveness_row', [
            'no' => 1,
            'title' => $course->title,
            'participants' => count($rows),
            'effectiveness' => learningEffectiveness($course->id),
        ])->render();

        return preg_replace('/\s+/', ' ', $html);
    }

    public function test_paired_enhancement_with_part_of_the_participants()
    {
        $html = $this->render([[60, 90], [70, 80], [65, null]]);

        $this->assertStringContainsString('aria-label="Rata-rata pre-test 65"', $html);
        $this->assertStringContainsString('aria-label="Rata-rata post-test 85"', $html);
        $this->assertStringContainsString('Naik 20 poin', $html);
        $this->assertStringContainsString('dari 2 dari 3 peserta', $html);
        $this->assertStringNotContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString('data-label="Peserta terdaftar">3<', $html);
    }

    public function test_no_participant_count_note_when_everyone_has_both_scores()
    {
        $html = $this->render([[60, 90], [70, 80]]);

        $this->assertStringContainsString('Naik 20 poin', $html);
        $this->assertStringNotContainsString('peserta</span>', $html);
        $this->assertStringNotContainsString('dsb-enhance__note', $html);
    }

    public function test_all_pre_tests_empty()
    {
        $html = $this->render([[null, 80], [null, 90]]);

        $this->assertStringContainsString('aria-label="Rata-rata pre-test belum ada nilai"', $html);
        $this->assertStringContainsString('belum ada nilai</span>', $html);
        $this->assertStringContainsString('aria-label="Rata-rata post-test 85"', $html);
        $this->assertStringContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString(self::NO_PAIR, $html);
        // The missing pre-test has no bar at all, not a 0-width one.
        $this->assertSame(1, substr_count($html, 'dsb-score__bar '));
        // Only the screen reader label keeps the plain hyphen.
        $this->assertStringNotContainsString('nilai pre-test dan post-test', $html);
    }

    public function test_scores_without_a_pair()
    {
        $html = $this->render([[60, null], [null, 80]]);

        $this->assertStringContainsString('aria-label="Rata-rata pre-test 60"', $html);
        $this->assertStringContainsString('aria-label="Rata-rata post-test 80"', $html);
        $this->assertStringContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString(self::NO_PAIR, $html);
    }

    public function test_no_scores_at_all()
    {
        $html = $this->render([[null, null], [null, null]]);

        $this->assertStringContainsString(self::NO_SCORE, $html);
        $this->assertStringContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString('<span class="dsb-enhance__note">Belum ada nilai</span>', $html);
        $this->assertStringNotContainsString('Tetap', $html);
        $this->assertStringNotContainsString('pre-test', $html);
    }

    public function test_equal_scores_show_tetap()
    {
        $html = $this->render([[70, 70], [50, 50]]);

        $this->assertStringContainsString('Tetap', $html);
        $this->assertStringNotContainsString('Belum dapat dihitung', $html);
    }

    public function test_drop_shows_turun()
    {
        $html = $this->render([[80, 70]]);

        $this->assertStringContainsString('Turun 10 poin', $html);
        $this->assertStringContainsString('dsb-trend--down', $html);
    }

    public function test_direction_follows_the_paired_enhancement_not_the_averages()
    {
        // Averages: pre (90 + 50) / 2 = 70, post 80, but the only pair dropped 10 points.
        $html = $this->render([[90, 80], [50, null]]);

        $this->assertStringContainsString('aria-label="Rata-rata pre-test 70"', $html);
        $this->assertStringContainsString('aria-label="Rata-rata post-test 80"', $html);
        $this->assertStringContainsString('Turun 10 poin', $html);
        $this->assertStringContainsString('dari 1 dari 2 peserta', $html);
    }

    public function test_course_without_finished_participants()
    {
        $html = $this->render([]);

        $this->assertStringContainsString('Belum ada peserta yang selesai', $html);
        $this->assertStringNotContainsString('Belum dapat dihitung', $html);
    }

    public function test_admin_dashboard_shows_the_reading_note()
    {
        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('The admin dashboard page needs PostgreSQL.');
        }
        config(['app.env' => 'local']);

        $course = $this->course([[null, 80], [null, 90]]);
        $course->forceFill(['published_at' => now()])->save();
        $admin = User::factory()->create(['role' => 'Admin', 'status' => 'Aktif',
            'phone_number' => '08'.random_int(1000000000, 9999999999)])->fresh();

        $html = $this->actingAs($admin)->withSession([
            'id' => $admin->id,
            'name' => $admin->name,
            'role' => 'Admin',
            'type_user' => $admin->type,
            'session_version' => (int) $admin->session_version,
        ])->get('/dashboard')->assertOk()->getContent();
        $html = preg_replace('/\s+/', ' ', $html);

        $this->assertStringContainsString('Cara membaca', $html);
        $this->assertStringContainsString('<th scope="col" class="dsb-table__num">Peserta terdaftar</th>', $html);
        $this->assertStringContainsString('M bukan angka di kolom Peserta terdaftar', $html);
        $this->assertStringContainsString('Kursus Efektivitas', $html);
        $this->assertStringContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString(self::NO_PAIR, $html);
    }
}
