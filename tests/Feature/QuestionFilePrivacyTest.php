<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Bank soal Excel uploads (questions with their answer keys) leave no copy on a
 * disk, also when a row is rejected (success and unreadable files are covered
 * in ExamQuestionDrawTest). questions:make-private deletes import leftovers of
 * older versions and moves old question files from the public disk.
 */
class QuestionFilePrivacyTest extends TestCase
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
        ])->fresh();
    }

    private function as(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(): Course
    {
        return Course::forceCreate(['title' => 'Kursus Upload', 'type' => 'One', 'order' => 1]);
    }

    private function temporary(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'soal');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    private function excel(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['No', 'Pertanyaan', 'Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Pilihan 4', 'Jawaban', 'Tipe'], null, 'A2');
        foreach ($rows as $i => $row) {
            $sheet->fromArray($row, null, 'A'.($i + 3));
        }
        $path = $this->temporary('');
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'format-soal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function assertNoImportFileLeft(): void
    {
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_rejected_import_leaves_no_file_behind()
    {
        $course = $this->course();

        $this->as($this->admin())->post('/master/course/'.$course->id.'/question/upload', ['excel' => $this->excel([
            [1, 'Apa itu pangan?', 'A', 'B', 'C', 'D', 9, 'Biasa'],
        ])])->assertSessionHas('failed');

        $this->assertSame(0, Question::count());
        $this->assertNoImportFileLeft();
    }

    public function test_the_command_only_reports_without_force()
    {
        Storage::disk('public')->put('import/admin-20260101-soal.xlsx', 'kunci jawaban');
        Storage::disk('public')->put('course/question/soal.pdf', 'materi ujian');

        $this->artisan('questions:make-private')
            ->expectsOutputToContain('import/): 1 file')
            ->expectsOutputToContain('Akan dihapus (import bank soal, 13 byte): import/admin-20260101-soal.xlsx')
            ->expectsOutputToContain('Akan dipindah (file soal, 12 byte, tidak dirujuk di database): course/question/soal.pdf')
            ->expectsOutputToContain('1 file import akan dihapus, 1 file soal akan dipindah, 0 dilewati.')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('import/admin-20260101-soal.xlsx');
        Storage::disk('public')->assertExists('course/question/soal.pdf');
        Storage::disk('local')->assertMissing('course/question/soal.pdf');
    }

    public function test_the_command_deletes_imports_and_moves_question_files_with_force()
    {
        Storage::disk('public')->put('import/admin-20260101-soal.xlsx', 'kunci jawaban');
        Storage::disk('public')->put('course/question/a.pdf', 'materi a');
        Storage::disk('public')->put('course/question/b.pdf', 'materi b');
        Storage::disk('local')->put('course/question/b.pdf', 'salinan b');
        Storage::disk('public')->put('course/content/materi.pdf', 'materi publik lain');
        Storage::disk('public')->put('sharing/info.pdf', 'informasi');
        $course = $this->course();
        Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi', 'order' => 1, 'file' => 'course/question/a.pdf']);

        $this->artisan('questions:make-private')
            ->expectsOutputToContain('dirujuk di contents.file): course/question/a.pdf')
            ->expectsOutputToContain('Lewati (sudah ada di private): course/question/b.pdf')
            ->assertSuccessful();

        $this->artisan('questions:make-private --force')
            ->expectsOutputToContain('Dihapus: 1, dipindah: 1, dilewati: 1, gagal: 0.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing('import/admin-20260101-soal.xlsx');
        Storage::disk('local')->assertMissing('import/admin-20260101-soal.xlsx');
        Storage::disk('public')->assertMissing('course/question/a.pdf');
        $this->assertSame('materi a', Storage::disk('local')->get('course/question/a.pdf'));
        // Same name on both disks: both kept for a manual check.
        $this->assertSame('materi b', Storage::disk('public')->get('course/question/b.pdf'));
        $this->assertSame('salinan b', Storage::disk('local')->get('course/question/b.pdf'));
        // Other public uploads are not touched.
        Storage::disk('public')->assertExists('course/content/materi.pdf');
        Storage::disk('public')->assertExists('sharing/info.pdf');

        // Running again only finds the file that was skipped.
        $this->artisan('questions:make-private --force')
            ->expectsOutputToContain('Dihapus: 0, dipindah: 0, dilewati: 1, gagal: 0.')
            ->assertSuccessful();
    }

    public function test_the_command_reports_when_nothing_is_left()
    {
        $this->artisan('questions:make-private --force')
            ->expectsOutputToContain('Tidak ada file import bank soal atau file soal di disk public.')
            ->assertSuccessful();
    }
}
