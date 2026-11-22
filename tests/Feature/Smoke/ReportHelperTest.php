<?php

namespace Tests\Feature\Smoke;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * learningEffectiveness() / sumTotalLearnByGroupUser() feed the admin dashboard,
 * which the page smoke test cannot render on SQLite. Their SQL is checked
 * directly instead; the table row is covered by DashboardEffectivenessRowTest.
 */
class ReportHelperTest extends TestCase
{
    use RefreshDatabase;

    public function test_learning_summary_per_course()
    {
        $course = Course::forceCreate(['title' => 'Kursus Uji', 'order' => 1]);
        $other = Course::forceCreate(['title' => 'Kursus Lain', 'order' => 2]);

        foreach ([[60, 80], [70, 100]] as [$pre, $post]) {
            $user = User::factory()->create(['phone_number' => '08'.random_int(1000000000, 9999999999)]);
            CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai', 'score_pre' => $pre, 'score_post' => $post]);
        }
        // Unfinished participants and other courses are not counted.
        $user = User::factory()->create(['phone_number' => '08'.random_int(1000000000, 9999999999)]);
        CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Proses', 'score_pre' => 0, 'score_post' => 0]);
        CourseUser::forceCreate(['course_id' => $other->id, 'user_id' => $user->id, 'status' => 'Selesai', 'score_pre' => 10, 'score_post' => 10]);

        $this->assertEquals(2, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertEquals(65, sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertEquals(90, sumTotalLearnByGroupUser($course->id, 'avgpost'));
        $this->assertEquals(25, sumTotalLearnByGroupUser($course->id, 'peningkatan'));

        // An id carrying SQL is only ever a bound value: it matches nothing
        // (SQLite) or is rejected as an invalid uuid (PostgreSQL).
        try {
            $this->assertSame('', sumTotalLearnByGroupUser("x' OR '1'='1", 'total'));
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('invalid input syntax for type uuid', $exception->getMessage());
        }
    }

    private function finished(Course $course, $pre, $post, bool $deleted = false): void
    {
        $user = User::factory()->create(['phone_number' => '08'.random_int(1000000000, 9999999999)]);
        CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai',
            'score_pre' => $pre, 'score_post' => $post, 'deleted_at' => $deleted ? now() : null]);
    }

    private function course(string $title): Course
    {
        return Course::forceCreate(['title' => $title, 'order' => 1]);
    }

    public function test_averages_skip_participants_without_a_score()
    {
        // Post-test 90, 80 and empty: average of the two scores, not of three rows.
        $course = $this->course('Kursus Nilai Kosong');
        $this->finished($course, 50, 90);
        $this->finished($course, 60, 80);
        $this->finished($course, 70, null);

        $this->assertEquals(3, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertEquals(60, sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertEquals(85, sumTotalLearnByGroupUser($course->id, 'avgpost'));
        // Paired: (40 + 20) / 2, the third participant has no post-test.
        $this->assertEquals(30, sumTotalLearnByGroupUser($course->id, 'peningkatan'));
        $this->assertSame(2, sumTotalLearnByGroupUser($course->id, 'paired'));
    }

    public function test_enhancement_is_the_paired_average()
    {
        $course = $this->course('Kursus Berpasangan');
        $this->finished($course, 60, 90);
        $this->finished($course, 70, 80);
        $this->finished($course, 65, null);

        $this->assertSame([
            'total' => 3,
            'avg_pre' => 65.0,
            'avg_post' => 85.0,
            'enhancement' => 20.0,
            'paired' => 2,
        ], learningEffectiveness($course->id));
    }

    public function test_empty_pre_test_with_a_post_test_score()
    {
        $course = $this->course('Kursus Pre Kosong');
        $this->finished($course, null, 80);
        $this->finished($course, 40, 60);

        $this->assertEquals(2, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertEquals(40, sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertEquals(70, sumTotalLearnByGroupUser($course->id, 'avgpost'));
        // Only the participant with both scores: 60 - 40.
        $this->assertEquals(20, sumTotalLearnByGroupUser($course->id, 'peningkatan'));
        $this->assertSame(1, sumTotalLearnByGroupUser($course->id, 'paired'));
    }

    public function test_all_pre_tests_empty_gives_no_enhancement()
    {
        $course = $this->course('Kursus Semua Pre Kosong');
        $this->finished($course, null, 80);
        $this->finished($course, null, 90);

        $result = learningEffectiveness($course->id);
        $this->assertSame(2, $result['total']);
        $this->assertNull($result['avg_pre']);
        $this->assertEquals(85, $result['avg_post']);
        $this->assertNull($result['enhancement']);
        $this->assertSame(0, $result['paired']);
        $this->assertNull(sumTotalLearnByGroupUser($course->id, 'peningkatan'));
    }

    public function test_scores_without_a_pair_give_no_enhancement()
    {
        $course = $this->course('Kursus Tanpa Pasangan');
        $this->finished($course, 60, null);
        $this->finished($course, null, 80);

        $result = learningEffectiveness($course->id);
        $this->assertEquals(60, $result['avg_pre']);
        $this->assertEquals(80, $result['avg_post']);
        $this->assertNull($result['enhancement']);
        $this->assertSame(0, $result['paired']);
    }

    public function test_a_zero_score_still_counts()
    {
        $course = $this->course('Kursus Nilai Nol');
        $this->finished($course, 0, 0);
        $this->finished($course, 0, 100);
        $this->finished($course, null, null);

        $this->assertEquals(3, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertSame(0.0, sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertEquals(50, sumTotalLearnByGroupUser($course->id, 'avgpost'));
        $this->assertEquals(50, sumTotalLearnByGroupUser($course->id, 'peningkatan'));
    }

    public function test_equal_scores_give_a_zero_enhancement_not_null()
    {
        $course = $this->course('Kursus Tetap');
        $this->finished($course, 70, 70);
        $this->finished($course, 50, 50);

        $this->assertSame(0.0, learningEffectiveness($course->id)['enhancement']);
    }

    public function test_deleted_enrolments_are_not_counted()
    {
        $course = $this->course('Kursus Pendaftaran Terhapus');
        $this->finished($course, 50, 90);
        $this->finished($course, 60, 80);
        $this->finished($course, 40, 40, true);

        $this->assertEquals(2, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertEquals(55, sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertEquals(85, sumTotalLearnByGroupUser($course->id, 'avgpost'));
        $this->assertEquals(30, sumTotalLearnByGroupUser($course->id, 'peningkatan'));
        $this->assertSame(2, sumTotalLearnByGroupUser($course->id, 'paired'));

        // A deleted enrolment is never a pair either.
        $unpaired = $this->course('Kursus Pasangan Terhapus');
        $this->finished($unpaired, 60, null);
        $this->finished($unpaired, 50, 90, true);
        $this->assertNull(learningEffectiveness($unpaired->id)['enhancement']);
        $this->assertSame(0, learningEffectiveness($unpaired->id)['paired']);

        // Only deleted enrolments: shown like a course without participants.
        $gone = $this->course('Kursus Terhapus Semua');
        $this->finished($gone, 40, 40, true);
        $this->assertSame('', sumTotalLearnByGroupUser($gone->id, 'total'));
        $this->assertNull(sumTotalLearnByGroupUser($gone->id, 'avgpost'));
    }

    public function test_course_without_any_score_has_no_values()
    {
        $course = $this->course('Kursus Tanpa Nilai');
        $this->finished($course, null, null);
        $this->finished($course, null, null);

        $this->assertEquals(2, sumTotalLearnByGroupUser($course->id, 'total'));
        $this->assertNull(sumTotalLearnByGroupUser($course->id, 'avgpre'));
        $this->assertNull(sumTotalLearnByGroupUser($course->id, 'avgpost'));
        $this->assertNull(sumTotalLearnByGroupUser($course->id, 'peningkatan'));
        $this->assertSame(0, sumTotalLearnByGroupUser($course->id, 'paired'));

        // No finished participant at all: empty total, no values.
        $empty = Course::forceCreate(['title' => 'Kursus Kosong', 'order' => 2]);
        $this->assertSame('', sumTotalLearnByGroupUser($empty->id, 'total'));
        $this->assertSame(['total' => 0, 'avg_pre' => null, 'avg_post' => null, 'enhancement' => null, 'paired' => 0],
            learningEffectiveness($empty->id));
    }
}
