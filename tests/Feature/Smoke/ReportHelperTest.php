<?php

namespace Tests\Feature\Smoke;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * sumTotalLearnByGroupUser() feeds the admin dashboard, which the page smoke
 * test cannot render on SQLite. Its SQL is checked directly instead.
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
}
