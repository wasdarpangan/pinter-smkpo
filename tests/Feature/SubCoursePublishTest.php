<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Publish dan batal publish di master/course hanya untuk pelatihan induk.
 * Sub pembelajaran (courses.course_id terisi) ditolak dan published_at-nya tidak berubah.
 */
class SubCoursePublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'Super Admin',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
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
        return Course::forceCreate(array_merge(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'lesson_hours' => 2], $attributes));
    }

    /** Pelatihan induk (tipe One atau Many) yang lolos semua validasi publish tingkat induk. */
    private function publishableCourse(string $type = 'One'): Course
    {
        Storage::disk('public')->put('course/certificate/bg.png', file_get_contents(public_path('img/logo.png')));
        Storage::disk('local')->put('course/certificate/sign.jpg', file_get_contents(public_path('img/certificate-bg-1.jpg')));
        $course = $this->course([
            'certificate_bg' => 'course/certificate/bg.png',
            'certificate_sign' => 'course/certificate/sign.jpg',
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
            'type' => $type,
        ]);
        for ($i = 1; $i <= 30; $i++) {
            Question::forceCreate(['course_id' => $course->id, 'type' => 'Biasa', 'label' => 'Soal '.$i, 'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]), 'correct_answer' => 1]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 10]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 10]);
        Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi', 'order' => 1]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Survei', 'order' => 1]);

        return $course;
    }

    private function sub(Course $parent, array $attributes = []): Course
    {
        $sub = $this->course(array_merge(['course_id' => $parent->id, 'title' => 'Sub', 'type' => 'One'], $attributes));
        Content::forceCreate(['course_id' => $sub->id, 'title' => 'Materi sub', 'order' => 1]);

        return $sub;
    }

    private function courseAction(string $action, Course $course)
    {
        return $this->as($this->admin())->post('/master/course/'.$action, ['id' => getEncryptId($course->id)]);
    }

    public function test_publishing_a_sub_course_is_refused()
    {
        $parent = $this->course(['type' => 'Many']);
        $sub = $this->sub($parent);

        $response = $this->courseAction('publish', $sub)->assertOk()->json();

        $this->assertSame('FAILED', $response['status']);
        $this->assertStringContainsString('Sub pembelajaran tidak dapat diterbitkan', $response['message']);
        $this->assertNull($sub->fresh()->published_at);
        $this->assertNull($parent->fresh()->published_at);
    }

    public function test_unpublishing_a_sub_course_is_refused_and_keeps_published_at()
    {
        $parent = $this->course(['type' => 'Many', 'published_at' => '2026-01-01 08:00:00']);
        $sub = $this->sub($parent, ['published_at' => '2026-01-02 09:00:00']);

        $response = $this->courseAction('unpublish', $sub)->assertOk()->json();

        $this->assertSame('FAILED', $response['status']);
        $this->assertStringContainsString('Penerbitan sub pembelajaran tidak dapat dibatalkan', $response['message']);
        $this->assertSame('2026-01-02 09:00:00', (string) $sub->fresh()->getRawOriginal('published_at'));
        $this->assertNotNull($parent->fresh()->published_at);
    }

    public function test_publishing_and_unpublishing_a_parent_course_still_works()
    {
        $course = $this->publishableCourse();

        $this->courseAction('publish', $course)->assertOk()->assertExactJson(['status' => 'OK', 'message' => 'Successfully']);
        $this->assertNotNull($course->fresh()->published_at);

        $this->courseAction('unpublish', $course)->assertOk();
        $this->assertNull($course->fresh()->published_at);
    }

    public function test_parent_course_publish_validations_still_apply()
    {
        $course = $this->course();

        $this->courseAction('publish', $course)->assertOk()->assertExactJson(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) materi!']);
        $this->assertNull($course->fresh()->published_at);
    }

    public function test_publishing_a_many_type_parent_course_succeeds()
    {
        $course = $this->publishableCourse('Many');
        $this->sub($course, ['title' => 'Modul 1']);
        $this->sub($course, ['title' => 'Modul 2', 'order' => 2]);

        $this->courseAction('publish', $course)->assertOk()->assertExactJson(['status' => 'OK', 'message' => 'Successfully']);
        $this->assertNotNull($course->fresh()->published_at);
    }

    public function test_sub_course_title_is_escaped_in_publish_validation_messages()
    {
        $payload = '<img src=x onerror=alert(1)>';
        $escaped = '&lt;img src=x onerror=alert(1)&gt;';

        // Sub tanpa materi.
        $course = $this->publishableCourse('Many');
        $this->course(['course_id' => $course->id, 'title' => $payload]);
        $response = $this->courseAction('publish', $course)->assertOk()->json();
        $this->assertSame('FAILED', $response['status']);
        $this->assertSame('Sub pembelajaran <b>'.$escaped.'</b> wajib ditambahkan minimal 1 (satu) materi!', $response['message']);
        $this->assertStringNotContainsString('<img', $response['message']);
        $this->assertNull($course->fresh()->published_at);

        // Sub dengan kuis tetapi tanpa bank soal.
        $course = $this->publishableCourse('Many');
        $this->sub($course, ['title' => $payload, 'has_quiz' => true]);
        $response = $this->courseAction('publish', $course)->assertOk()->json();
        $this->assertSame('Sub pembelajaran <b>'.$escaped.'</b> wajib ditambahkan minimal 1 (satu) bank soal untuk Kuis!', $response['message']);

        // Sub dengan kuis dan bank soal, tetapi tanpa settingan Quiz.
        $course = $this->publishableCourse('Many');
        $sub = $this->sub($course, ['title' => $payload, 'has_quiz' => true]);
        Question::forceCreate(['course_id' => $sub->id, 'type' => 'Biasa', 'label' => 'Soal sub', 'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]), 'correct_answer' => 1]);
        $response = $this->courseAction('publish', $course)->assertOk()->json();
        $this->assertSame('Sub pembelajaran <b>'.$escaped.'</b> wajib ditambahkan settingan kategori Quiz pada menu Kuis!', $response['message']);
    }

    public function test_migration_clears_published_at_on_sub_courses_only()
    {
        $parent = $this->course(['type' => 'Many', 'published_at' => '2026-01-01 08:00:00']);
        $published = $this->sub($parent, ['published_at' => '2026-01-02 09:00:00']);
        $deleted = $this->sub($parent, ['published_at' => '2026-01-03 10:00:00', 'deleted_at' => '2026-02-01 00:00:00']);
        $unpublished = $this->sub($parent);
        $single = $this->course(['published_at' => '2026-01-04 11:00:00']);

        $migration = require database_path('migrations/2026_11_17_000000_clear_published_at_on_sub_courses.php');
        $migration->up();

        $this->assertNull($published->fresh()->published_at);
        $this->assertNull($deleted->fresh()->published_at);
        $this->assertNull($unpublished->fresh()->published_at);
        $this->assertSame('2026-01-01 08:00:00', (string) $parent->fresh()->getRawOriginal('published_at'));
        $this->assertSame('2026-01-04 11:00:00', (string) $single->fresh()->getRawOriginal('published_at'));

        // Dijalankan ulang pada data yang sudah bersih: tidak ada yang berubah.
        $migration->up();
        $this->assertNotNull($parent->fresh()->published_at);
        $this->assertNotNull($single->fresh()->published_at);
    }
}
