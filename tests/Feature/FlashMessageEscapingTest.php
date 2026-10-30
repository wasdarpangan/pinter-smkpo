<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Reference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Pesan notifikasi (success/failed/warning) dirender sebagai HTML agar <b> tetap
 * tampil tebal; data dan input yang disisipkan ke pesan harus di-escape.
 */
class FlashMessageEscapingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'Admin',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function as(User $user)
    {
        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(): Course
    {
        $category = Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Kategori Uji', 'order' => 1]);

        return Course::forceCreate(['title' => 'Kursus Uji', 'category_id' => $category->id, 'type' => 'Many', 'order' => 1]);
    }

    public function test_course_category_update_message_escapes_the_label_and_names_the_right_module()
    {
        $category = Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Lama', 'order' => 1]);

        $this->as($this->admin())->post('/master/course/category/update', [
            'id' => $category->id,
            'label' => 'Pangan &lt;svg onload=alert(1)&gt; & Gizi',
            'order' => 1,
        ])->assertSessionHas('success', 'Kategori Pembelajaran <b>Pangan &amp;lt;svg onload=alert(1)&amp;gt; &amp; Gizi</b> berhasil diperbarui.');
    }

    public static function quizActions(): array
    {
        return [['store'], ['update']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('quizActions')]
    public function test_quiz_category_outside_the_form_options_is_rejected(string $action)
    {
        $course = $this->course();
        $quiz = Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 1]);

        $this->as($this->admin())->post('/master/course/'.$course->id.'/quiz/'.$action, [
            'id' => $quiz->id,
            'title' => 'Kuis',
            'category' => '<img src=x onerror=alert(1)>',
            'duration' => 10,
            'score_min' => 0,
            'total_soal' => 1,
        ])->assertSessionHasErrors(['category' => 'Kategori tidak valid.']);

        $this->assertSame(1, Quiz::count());
        $this->assertSame('Pre Test', $quiz->fresh()->category);
    }

    public function test_duplicate_quiz_category_message_is_plain_text()
    {
        $course = $this->course();
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 1]);

        $this->as($this->admin())->post('/master/course/'.$course->id.'/quiz/store', [
            'title' => 'Pre lagi',
            'category' => 'Pre Test',
            'duration' => 10,
            'score_min' => 0,
            'total_soal' => 1,
        ])->assertSessionHas('failed', 'Kategori Pre Test sudah ditambahkan sebelumnya!');
    }

    public function test_question_upload_failure_does_not_expose_exception_details()
    {
        $course = $this->course();
        Question::creating(function () {
            throw new \RuntimeException('SQLSTATE[XX000]: <script>alert(1)</script> insert into questions');
        });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['No', 'Pertanyaan', 'Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Pilihan 4', 'Jawaban', 'Tipe'], null, 'A2');
        $sheet->fromArray([1, 'Apa itu pangan?', 'A', 'B', 'C', 'D', 1, 'Biasa'], null, 'A3');
        $path = tempnam(sys_get_temp_dir(), 'soal').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile($path, 'soal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->as($this->admin())->post('/master/course/'.$course->id.'/question/upload', ['excel' => $file])
            ->assertSessionHas('failed', 'Upload soal gagal. Periksa kembali format dan isi file.');
        $this->assertSame(0, Question::count());
        @unlink($path);
    }
}
