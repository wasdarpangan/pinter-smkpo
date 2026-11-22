<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserComment;
use App\Models\CourseUserLike;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * course/view, add, like and comment only work for courses shown in the
 * catalog: published main courses that are not deleted.
 */
class CourseCatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function user(): User
    {
        return User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function as(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(array $attributes = []): Course
    {
        $course = Course::forceCreate(array_merge(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'published_at' => now()], $attributes));
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 1]);

        return $course;
    }

    public static function hiddenCourses(): array
    {
        return [
            'not published' => [['published_at' => null]],
            'deleted' => [['deleted_at' => '2026-11-01 00:00:00']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hiddenCourses')]
    public function test_hidden_courses_cannot_be_opened_joined_liked_or_commented(array $attributes)
    {
        $course = $this->course($attributes);
        $user = $this->user();

        $this->as($user)->get('/course/view?id='.$course->id)->assertNotFound();
        $this->as($user)->get('/course/add?id='.getEncryptId($course->id))->assertNotFound();
        $this->as($user)->post('/course/like', ['id' => $course->id, 'type' => 'like'])->assertNotFound();
        $this->as($user)->post('/course/comment', ['id' => $course->id, 'comment' => 'Halo'])->assertNotFound();

        $this->assertSame(0, CourseUser::where('course_id', $course->id)->count());
        $this->assertSame(0, CourseUserLike::where('course_id', $course->id)->count());
        $this->assertSame(0, CourseUserComment::where('course_id', $course->id)->count());
    }

    public function test_a_sub_course_cannot_be_joined_on_its_own()
    {
        $parent = $this->course(['type' => 'Many']);
        $sub = $this->course(['course_id' => $parent->id]);

        $this->as($this->user())->get('/course/add?id='.getEncryptId($sub->id))->assertNotFound();
        $this->assertSame(0, CourseUser::where('course_id', $sub->id)->count());
    }

    public function test_published_courses_work_as_before()
    {
        $course = $this->course();
        $user = $this->user();

        $this->as($user)->get('/course/view?id='.$course->id)->assertOk();
        $this->as($user)->post('/course/like', ['id' => $course->id, 'type' => 'like'])->assertJson(['status' => true]);
        $this->as($user)->post('/course/comment', ['id' => $course->id, 'comment' => 'Halo'])->assertSessionHas('success');
        $this->as($user)->get('/course/add?id='.getEncryptId($course->id))->assertRedirect();
        $cu = CourseUser::where('course_id', $course->id)->where('user_id', $user->id)->first();
        $this->assertNotNull($cu);
    }
}
