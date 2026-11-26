<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserQuestion;
use App\Models\CourseUserQuestionDraw;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Services\Exam\QuestionDraw;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Questions of an exam attempt (Pre Test, Kuis, Post Test): drawn once, never
 * twice in one attempt, unseen questions first across attempts, and only the
 * participant who owns the attempt can open or answer it.
 */
class ExamQuestionDrawTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function user(string $role = 'Peserta'): User
    {
        return User::factory()->create([
            'role' => $role,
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

    private function course(int $pool, int $preTotal = 10, int $postTotal = 10): Course
    {
        $course = Course::forceCreate(['title' => 'Kursus Ujian', 'type' => 'One', 'order' => 1]);
        for ($i = 1; $i <= $pool; $i++) {
            Question::forceCreate([
                'course_id' => $course->id,
                'type' => 'Pilihan Ganda',
                'label' => 'Soal '.$i,
                'answers' => json_encode([
                    ['order' => 1, 'label' => 'Benar'],
                    ['order' => 2, 'label' => 'Salah'],
                ]),
                'correct_answer' => 1,
            ]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => $preTotal]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => $postTotal]);

        return $course;
    }

    private function enrol(Course $course, User $user, string $status = 'Belum Aktif'): CourseUser
    {
        return CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => $status]);
    }

    private function quiz(Course $course, string $category): Quiz
    {
        return Quiz::where('course_id', $course->id)->where('category', $category)->firstOrFail();
    }

    private function questionIds(CourseUser $cu, Quiz $quiz): array
    {
        return CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->orderBy('order')->pluck('question_id')->all();
    }

    public function test_an_attempt_gets_distinct_questions_numbered_once()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();

        $rows = CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->get();
        $this->assertCount(10, $rows);
        $this->assertCount(10, array_unique($rows->pluck('question_id')->all()));
        $this->assertSame(range(1, 10), $rows->pluck('order')->map(fn ($o) => (int) $o)->all());
    }

    public function test_reopening_an_attempt_keeps_the_same_questions()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $pre = $this->quiz($course, 'Pre Test');

        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();
        $first = $this->questionIds($cu, $pre);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();
        $this->assertTrue(QuestionDraw::ensure($cu, $pre, $course->id, $user->id));

        $this->assertSame($first, $this->questionIds($cu, $pre));
        $this->assertSame(10, CourseUserQuestionDraw::where('course_user_id', $cu->id)->sum('times_drawn'));
    }

    public function test_a_second_set_for_the_same_attempt_is_rejected_by_the_database()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $pre = $this->quiz($course, 'Pre Test');
        QuestionDraw::ensure($cu, $pre, $course->id, $user->id);
        $existing = CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->firstOrFail();

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        CourseUserQuestion::create([
            'course_user_id' => $cu->id,
            'quiz_id' => $pre->id,
            'question_id' => $existing->question_id,
            'category' => 'Pre Test',
            'order' => 11,
        ]);
    }

    public function test_post_test_prefers_questions_not_given_in_the_pre_test()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        QuestionDraw::ensure($cu, $this->quiz($course, 'Pre Test'), $course->id, $user->id);
        QuestionDraw::ensure($cu, $this->quiz($course, 'Post Test'), $course->id, $user->id);

        $pre = $this->questionIds($cu, $this->quiz($course, 'Pre Test'));
        $post = $this->questionIds($cu, $this->quiz($course, 'Post Test'));
        $this->assertCount(10, $post);
        $this->assertSame([], array_values(array_intersect($pre, $post)));
    }

    public function test_post_test_retake_prefers_questions_not_seen_before()
    {
        $course = $this->course(30);
        $course->forceFill(['type' => 'Many'])->save();
        $user = $this->user();
        $cu = $this->enrol($course, $user, 'Selesai Post Test');
        $cu->forceFill(['exam_result_post' => 'Tidak Lulus', 'not_pass' => 1])->save();
        $post = $this->quiz($course, 'Post Test');

        QuestionDraw::ensure($cu, $this->quiz($course, 'Pre Test'), $course->id, $user->id);
        QuestionDraw::ensure($cu, $post, $course->id, $user->id);
        $seen = CourseUserQuestion::where('course_user_id', $cu->id)->pluck('question_id')->all();

        $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId('repost').'&id='.$cu->id)->assertRedirect();
        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertOk();

        $retake = $this->questionIds($cu, $post);
        $this->assertCount(10, $retake);
        $this->assertSame([], array_values(array_intersect($seen, $retake)));
    }

    public function test_a_small_pool_reuses_the_least_seen_questions_without_duplicates()
    {
        $course = $this->course(12);
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        QuestionDraw::ensure($cu, $this->quiz($course, 'Pre Test'), $course->id, $user->id);
        $pre = $this->questionIds($cu, $this->quiz($course, 'Pre Test'));
        QuestionDraw::ensure($cu, $this->quiz($course, 'Post Test'), $course->id, $user->id);
        $post = $this->questionIds($cu, $this->quiz($course, 'Post Test'));

        $this->assertCount(10, $post);
        $this->assertCount(10, array_unique($post));
        // Both questions the Pre Test did not use are in the Post Test.
        $unseen = Question::where('course_id', $course->id)->whereNotIn('id', $pre)->pluck('id')->all();
        $this->assertCount(2, $unseen);
        $this->assertSame([], array_values(array_diff($unseen, $post)));
    }

    public function test_question_navigation_by_number()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        $this->as($user)->get('/mycourse/pre?id='.$cu->id.'&order=3')->assertOk()->assertViewHas('question', fn ($q) => (int) $q->order === 3);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id.'&order=11')->assertNotFound();
        $this->as($user)->get('/mycourse/pre?id='.$cu->id.'&order=abc')->assertNotFound();
    }

    public function test_another_participant_cannot_open_or_change_an_attempt()
    {
        $course = $this->course(20);
        $owner = $this->user();
        $other = $this->user();
        $cu = $this->enrol($course, $owner);

        $this->as($other)->get('/mycourse/pre?id='.$cu->id)->assertForbidden();
        $this->assertSame(0, CourseUserQuestion::where('course_user_id', $cu->id)->count());

        $this->as($owner)->get('/mycourse/pre?id='.$cu->id)->assertOk();
        $item = CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->firstOrFail();

        $this->as($other)->post('/mycourse/answer_save', [
            'cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'category' => 'Pre Test', 'quiz_time' => 100,
        ])->assertForbidden();
        $this->as($other)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Pre Test', 'time' => 1])->assertForbidden();
        $this->as($other)->post('/mycourse/auto_submit', ['id' => $cu->id, 'quiz_id' => $this->quiz($course, 'Pre Test')->id, 'time' => 0])->assertForbidden();
        $this->assertNull($item->fresh()->user_answer);

        $this->as($other)->get('/mycourse/start?id='.$cu->id)->assertForbidden();
        $this->as($other)->get('/mycourse/preview-pre?id='.$cu->id)->assertForbidden();
        $this->as($other)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$this->quiz($course, 'Pre Test')->id)->assertForbidden();
    }

    public function test_admin_can_open_read_only_pages_but_not_take_the_exam()
    {
        $course = $this->course(20);
        $owner = $this->user();
        $admin = $this->user('Admin');
        $cu = $this->enrol($course, $owner);

        $this->as($admin)->get('/mycourse/pre?id='.$cu->id)->assertForbidden();
        $this->as($admin)->get('/mycourse/preview-pre?id='.$cu->id)->assertOk();
    }

    public function test_an_answer_must_belong_to_the_attempt_and_be_one_of_its_options()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $otherCu = $this->enrol($this->course(20), $this->user());
        QuestionDraw::ensure($otherCu, Quiz::where('course_id', $otherCu->course_id)->where('category', 'Pre Test')->firstOrFail(), $otherCu->course_id, $otherCu->user_id);
        $foreign = CourseUserQuestion::where('course_user_id', $otherCu->id)->firstOrFail();

        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();
        $item = CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->firstOrFail();

        // A question of someone else's attempt, sent with my own attempt id.
        $this->as($user)->post('/mycourse/answer_save', [
            'cu_id' => $cu->id, 'cuq_id' => $foreign->id, 'option' => 1, 'category' => 'Pre Test', 'quiz_time' => 100,
        ])->assertNotFound();
        $this->assertNull($foreign->fresh()->user_answer);

        $this->as($user)->post('/mycourse/answer_save', [
            'cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 9, 'category' => 'Pre Test', 'quiz_time' => 100,
        ])->assertSessionHasErrors('option');
        $this->assertNull($item->fresh()->user_answer);

        $this->as($user)->post('/mycourse/answer_save', [
            'cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'category' => 'Pre Test', 'quiz_time' => 100,
        ])->assertRedirect('mycourse/pre?id='.$cu->id.'&order=2');
        $this->assertSame(1, (int) $item->fresh()->user_answer);
        $this->assertEquals(10, $item->fresh()->poin);
    }

    public function test_total_soal_must_be_a_positive_whole_number_and_a_small_pool_warns()
    {
        $course = Course::forceCreate(['title' => 'Kursus Master', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Super Admin');
        $url = '/master/course/'.$course->id.'/quiz/store';
        $form = ['title' => 'Pre', 'category' => 'Pre Test', 'duration' => 10, 'score_min' => 0, 'course_id' => $course->id];

        foreach ([0, -1, 2.5] as $invalid) {
            $this->as($admin)->post($url, $form + ['total_soal' => $invalid])->assertSessionHasErrors('total_soal');
        }

        $this->as($admin)->post($url, $form + ['total_soal' => 5])
            ->assertRedirect()
            ->assertSessionHas('warning');
        $this->assertSame(1, Quiz::where('course_id', $course->id)->count());
    }

    private function addQuestion(Course $course, string $label, array $options = ['Benar', 'Salah']): Question
    {
        return Question::forceCreate([
            'course_id' => $course->id,
            'type' => 'Biasa',
            'label' => $label,
            'answers' => json_encode(array_map(fn ($option, $i) => ['order' => $i + 1, 'label' => $option], $options, array_keys($options))),
            'correct_answer' => 1,
        ]);
    }

    public function test_questions_with_the_same_text_count_as_one()
    {
        $course = $this->course(9, 10, 10);
        $twin = $this->addQuestion($course, 'Apa itu HACCP?');
        $this->addQuestion($course, '  apa itu   haccp ');
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        QuestionDraw::ensure($cu, $this->quiz($course, 'Pre Test'), $course->id, $user->id);
        $labels = CourseUserQuestion::where('course_user_id', $cu->id)->pluck('question_label')
            ->map(fn ($label) => Question::questionKey($label, $twin->answers))->all();

        // 10 unique texts exist (9 + the twin pair), so the attempt holds each text once.
        $this->assertCount(10, $labels);
        $this->assertCount(10, array_unique($labels));
        $this->assertSame(1, count(array_keys($labels, Question::questionKey($twin->label, $twin->answers))));
    }

    public function test_seeing_one_twin_counts_for_the_other()
    {
        $course = $this->course(20, 1, 10);
        $twins = [$this->addQuestion($course, 'Soal kembar')->id, $this->addQuestion($course, 'SOAL KEMBAR.')->id];
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $pre = $this->quiz($course, 'Pre Test');

        // Make the twin the only unseen-looking candidate for the Pre Test.
        foreach (Question::where('course_id', $course->id)->whereNotIn('id', $twins)->get() as $question) {
            CourseUserQuestionDraw::create(['course_user_id' => $cu->id, 'question_id' => $question->id, 'times_drawn' => 1]);
        }
        QuestionDraw::ensure($cu, $pre, $course->id, $user->id);
        $this->assertSame('soal kembar|benar|salah', Question::questionKey(CourseUserQuestion::where('course_user_id', $cu->id)->value('question_label'), CourseUserQuestion::where('course_user_id', $cu->id)->value('answers')));
        // Forget the seeded history: only the twin given in the Pre Test has been seen now.
        $given = CourseUserQuestion::where('course_user_id', $cu->id)->value('question_id');
        CourseUserQuestionDraw::where('course_user_id', $cu->id)->where('question_id', '!=', $given)->delete();

        QuestionDraw::ensure($cu, $this->quiz($course, 'Post Test'), $course->id, $user->id);
        $post = CourseUserQuestion::where('course_user_id', $cu->id)->where('category', 'Post Test')->get()
            ->map(fn ($row) => Question::questionKey($row->question_label, $row->answers))->all();
        $this->assertNotContains('soal kembar|benar|salah', $post);
    }

    // Each entry: question text, or [question text, [4 options]] (default "Pilihan 1".."Pilihan 4").
    private function uploadFile(array $labels): \Illuminate\Http\UploadedFile
    {
        $sheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $sheet->getActiveSheet();
        foreach ($labels as $i => $entry) {
            [$label, $options] = is_array($entry) ? $entry : [$entry, ['Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Pilihan 4']];
            $row = $i + 3;
            $ws->setCellValue('B'.$row, $label);
            foreach (['C', 'D', 'E', 'F'] as $j => $col) {
                $ws->setCellValue($col.$row, $options[$j]);
            }
            $ws->setCellValue('G'.$row, 1);
            $ws->setCellValue('H'.$row, 'Biasa');
        }
        $path = tempnam(sys_get_temp_dir(), 'soal').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sheet))->save($path);

        return new \Illuminate\Http\UploadedFile($path, 'format-soal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_question_upload_never_keeps_a_copy_of_the_excel_on_a_disk()
    {
        // The question bank holds the answer keys; a copy on the public disk could be
        // downloaded through /storage without logging in.
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        $course = Course::forceCreate(['title' => 'Kursus Upload', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Super Admin');

        $this->as($admin)->post('/master/course/'.$course->id.'/question/upload', ['course_id' => $course->id, 'excel' => $this->uploadFile(['Soal satu', 'Soal dua'])])
            ->assertSessionHas('success');

        $this->assertSame(2, Question::where('course_id', $course->id)->count());
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('public')->allFiles());
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('local')->allFiles());
    }

    public function test_unreadable_question_excel_is_rejected_without_leaving_a_copy()
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        $course = Course::forceCreate(['title' => 'Kursus Upload', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Super Admin');

        // A ZIP archive with the .xlsx name passes the type check but is not a workbook.
        $path = tempnam(sys_get_temp_dir(), 'soal').'.xlsx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('bukan-excel.txt', 'isi');
        $zip->close();
        $file = new \Illuminate\Http\UploadedFile($path, 'format-soal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->as($admin)->post('/master/course/'.$course->id.'/question/upload', ['course_id' => $course->id, 'excel' => $file])
            ->assertSessionHas('failed', fn ($m) => str_contains($m, 'File Excel tidak dapat dibaca'));

        $this->assertSame(0, Question::where('course_id', $course->id)->count());
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('public')->allFiles());
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('local')->allFiles());
    }

    public function test_upload_rejects_questions_with_the_same_text()
    {
        $course = Course::forceCreate(['title' => 'Kursus Upload', 'type' => 'One', 'order' => 1]);
        $this->addQuestion($course, 'Apa itu sanitasi?', ['Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Pilihan 4']);
        $admin = $this->user('Super Admin');
        $url = '/master/course/'.$course->id.'/question/upload';

        $this->as($admin)->post($url, ['course_id' => $course->id, 'excel' => $this->uploadFile(['Soal satu', 'Soal dua', 'soal SATU'])])
            ->assertSessionHas('failed', fn ($m) => str_contains($m, 'baris 5 sama dengan baris 3'));
        $this->as($admin)->post($url, ['course_id' => $course->id, 'excel' => $this->uploadFile(['Soal tiga', 'APA ITU SANITASI'])])
            ->assertSessionHas('failed', fn ($m) => str_contains($m, 'baris 4 sudah ada di bank soal'));
        $this->assertSame(1, Question::where('course_id', $course->id)->count());

        $this->as($admin)->post($url, ['course_id' => $course->id, 'excel' => $this->uploadFile(['Soal satu', 'Soal dua'])])
            ->assertSessionHas('success');
        $this->assertSame(3, Question::where('course_id', $course->id)->count());
    }

    public function test_publish_requires_enough_unique_questions()
    {
        // Pre Test 10 + 2 x Post Test 10 = 30 unique questions needed.
        $course = $this->course(29);
        // Background and signature specimen must both exist in storage (CertificateAssets).
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('public')->put('certificate/bg.png', 'bg');
        \Illuminate\Support\Facades\Storage::disk('local')->put('course/certificate/sign.png', 'ttd');
        $course->forceFill(['certificate_bg' => 'certificate/bg.png', 'certificate_sign' => 'course/certificate/sign.png'])->save();
        \App\Models\Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi', 'order' => 1]);
        \App\Models\Survey::forceCreate(['course_id' => $course->id, 'label' => 'Survei', 'order' => 1]);
        $admin = $this->user('Super Admin');
        $publish = fn () => $this->as($admin)->post('/master/course/publish', ['id' => getEncryptId($course->id)])->json();

        $this->addQuestion($course, 'soal 1');
        $result = $publish();
        $this->assertSame('FAILED', $result['status']);
        $this->assertStringContainsString('<b>29</b> soal unik', $result['message']);
        $this->assertStringContainsString('1 soal kembar (teks dan opsi jawaban sama) tidak dihitung', $result['message']);
        $this->assertNull($course->fresh()->published_at);

        $this->addQuestion($course, 'Soal 30');
        $this->assertSame('OK', $publish()['status']);
        $this->assertNotNull($course->fresh()->published_at);
    }

    public function test_question_key_keeps_options_and_comparison_symbols()
    {
        $options = json_encode([['order' => 1, 'label' => 'Ya'], ['order' => 2, 'label' => 'Tidak']]);
        $swapped = json_encode([['order' => 1, 'label' => 'tidak'], ['order' => 2, 'label' => 'YA']]);
        $other = json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]);

        $this->assertSame(Question::questionKey('Apa itu HACCP?', $options), Question::questionKey('  apa itu  haccp', $swapped));
        $this->assertNotSame(Question::questionKey('Pernyataan yang benar adalah', $options), Question::questionKey('Pernyataan yang benar adalah', $other));
        $this->assertNotSame(Question::questionKey('pH < 4,6 termasuk', $options), Question::questionKey('pH > 4,6 termasuk', $options));
    }

    public function test_upload_accepts_the_same_text_with_other_options()
    {
        $course = Course::forceCreate(['title' => 'Kursus Upload', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Super Admin');

        $this->as($admin)->post('/master/course/'.$course->id.'/question/upload', ['course_id' => $course->id, 'excel' => $this->uploadFile([
            ['Pernyataan berikut yang benar adalah', ['A1', 'A2', 'A3', 'A4']],
            ['Pernyataan berikut yang benar adalah', ['B1', 'B2', 'B3', 'B4']],
            ['pH < 4,6 termasuk pangan asam', ['Ya', 'Tidak', 'Ragu', 'Lainnya']],
            ['pH > 4,6 termasuk pangan asam', ['Ya', 'Tidak', 'Ragu', 'Lainnya']],
        ])])->assertSessionHas('success');

        $this->assertSame(4, Question::where('course_id', $course->id)->count());
        $this->assertSame(4, Question::uniqueCount($course->id));
    }

    public function test_question_form_actions_are_not_available()
    {
        $course = Course::forceCreate(['title' => 'Kursus Form', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Super Admin');
        $base = '/master/course/'.$course->id.'/question/';

        $this->as($admin)->get($base.'create?course_id='.$course->id)->assertNotFound();
        $this->as($admin)->post($base.'store', ['course_id' => $course->id, 'label' => 'x'])->assertNotFound();
        $this->as($admin)->post($base.'update', ['course_id' => $course->id, 'label' => 'x'])->assertNotFound();
        $this->assertSame(0, Question::where('course_id', $course->id)->count());
    }

    public function test_a_question_deleted_and_uploaded_again_still_counts_as_seen()
    {
        $course = $this->course(20, 1, 10);
        $user = $this->user();
        $cu = $this->enrol($course, $user);

        QuestionDraw::ensure($cu, $this->quiz($course, 'Pre Test'), $course->id, $user->id);
        $given = Question::findOrFail(CourseUserQuestion::where('course_user_id', $cu->id)->value('question_id'));

        // Admin deletes the question and adds it again with the same text and options.
        $given->forceFill(['deleted_at' => now()])->save();
        $again = Question::forceCreate(['course_id' => $course->id, 'type' => 'Biasa', 'label' => $given->label, 'answers' => $given->answers, 'correct_answer' => 1]);

        QuestionDraw::ensure($cu, $this->quiz($course, 'Post Test'), $course->id, $user->id);
        $this->assertNotContains($again->id, $this->questionIds($cu, $this->quiz($course, 'Post Test')));
    }

    public function test_after_restart_the_pre_test_avoids_every_question_seen_before()
    {
        $course = $this->course(40);
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $pre = $this->quiz($course, 'Pre Test');
        $post = $this->quiz($course, 'Post Test');

        QuestionDraw::ensure($cu, $pre, $course->id, $user->id);
        QuestionDraw::ensure($cu, $post, $course->id, $user->id);
        CourseUserQuestion::where('course_user_id', $cu->id)->where('category', 'Post Test')->delete();
        QuestionDraw::ensure($cu, $post, $course->id, $user->id);
        $seen = CourseUserQuestionDraw::where('course_user_id', $cu->id)->pluck('question_id')->all();
        $this->assertCount(30, $seen);

        $course->forceFill(['type' => 'Many'])->save();
        // Default: 2 retakes, so the third failure leads to Pelatihan Ulang.
        $cu->forceFill(['status' => 'Selesai Post Test', 'exam_result_post' => 'Tidak Lulus', 'not_pass' => 3])->save();
        $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId('restart').'&id='.$cu->id)->assertRedirect('mycourse/pre?id='.$cu->id);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();

        $again = $this->questionIds($cu, $pre);
        $this->assertCount(10, $again);
        $this->assertSame([], array_values(array_intersect($seen, $again)));
    }

    private function answerAll(User $user, CourseUser $cu, string $category, string $sent, int $option = 1)
    {
        $response = null;
        foreach (CourseUserQuestion::where('course_user_id', $cu->id)->where('category', $category)->orderBy('order')->get() as $item) {
            $response = $this->as($user)->post('/mycourse/answer_save', [
                'cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => $option, 'category' => $sent, 'quiz_time' => 100,
            ]);
        }
        return $response;
    }

    public function test_the_exam_type_comes_from_the_question_not_from_the_form()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();

        $this->answerAll($user, $cu, 'Pre Test', 'Post Test');

        $cu->refresh();
        $this->assertSame('Selesai Pre Test', $cu->status);
        $this->assertEquals(100, $cu->score_pre);
        $this->assertNull($cu->score_post);
    }

    public function test_answers_are_rejected_once_the_exam_is_finished()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user, 'Post Test');
        $post = $this->quiz($course, 'Post Test');
        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertOk();

        // All wrong: Tidak Lulus.
        $this->answerAll($user, $cu, 'Post Test', 'Post Test', 2);
        $cu->refresh();
        $this->assertSame('Selesai Post Test', $cu->status);
        $this->assertSame('Tidak Lulus', $cu->exam_result_post);

        // Changing the answers afterwards is refused and nothing is recalculated.
        $this->answerAll($user, $cu, 'Post Test', 'Post Test', 1)->assertSessionHas('failed');
        $this->assertSame(0, CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $post->id)->where('user_answer', 1)->count());
        $cu->refresh();
        $this->assertSame('Tidak Lulus', $cu->exam_result_post);
        $this->assertSame(1, (int) $cu->not_pass);

        // The timer firing after submit does not change the result either.
        $this->as($user)->post('/mycourse/auto_submit', ['id' => $cu->id, 'quiz_id' => $post->id, 'time' => 0])->assertJson(['status' => true]);
        $this->assertSame(1, (int) $cu->fresh()->not_pass);

        // A quiz of another course cannot be submitted for this attempt.
        $other = $this->course(20);
        $this->as($user)->post('/mycourse/auto_submit', ['id' => $cu->id, 'quiz_id' => $this->quiz($other, 'Pre Test')->id, 'time' => 0])->assertNotFound();
    }

    public function test_result_page_only_shows_quizzes_of_the_enrolment_and_changes_nothing()
    {
        $course = $this->course(20);
        $user = $this->user();
        $admin = $this->user('Admin');
        $cu = $this->enrol($course, $user);
        $pre = $this->quiz($course, 'Pre Test');
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk();
        // Two correct answers, then the exam is submitted by the timer.
        foreach (CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->take(2)->get() as $item) {
            $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'quiz_time' => 100]);
        }
        $this->as($user)->post('/mycourse/auto_submit', ['id' => $cu->id, 'quiz_id' => $pre->id, 'time' => 0])->assertJson(['status' => true]);
        $stored = $cu->fresh()->only(['score_pre', 'score_post', 'score_quiz', 'status', 'updated_at']);
        $this->assertEquals(20, $stored['score_pre']);

        // A quiz of another course, or the Post Test that has no answers yet: no overwrite.
        $other = $this->course(20);
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$this->quiz($other, 'Pre Test')->id)->assertNotFound();
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$this->quiz($course, 'Post Test')->id)->assertOk();
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$pre->id)->assertOk();
        $this->as($admin)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$pre->id)->assertOk();

        $this->assertEquals($stored, $cu->fresh()->only(['score_pre', 'score_post', 'score_quiz', 'status', 'updated_at']));
    }

    public static function retakeCases(): array
    {
        return [
            'repost after passing' => ['repost', 'Lulus', 1],
            'repost after the retakes were used' => ['repost', 'Tidak Lulus', 3],
            'restart while a retake is still available' => ['restart', 'Tidak Lulus', 1],
            'restart on the last retake' => ['restart', 'Tidak Lulus', 2],
            'restart after passing' => ['restart', 'Lulus', 3],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('retakeCases')]
    public function test_retake_links_only_work_when_the_result_page_offers_them(string $act, string $result, int $notPass)
    {
        $course = $this->course(20);
        $course->forceFill(['type' => 'Many'])->save();
        $user = $this->user();
        $cu = $this->enrol($course, $user, 'Selesai Post Test');
        $cu->forceFill(['exam_result_post' => $result, 'not_pass' => $notPass, 'score_post' => 50])->save();
        QuestionDraw::ensure($cu, $this->quiz($course, 'Post Test'), $course->id, $user->id);

        $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId($act).'&id='.$cu->id)
            ->assertRedirect('mycourse/start?id='.$cu->id)
            ->assertSessionHas('failed');

        $cu->refresh();
        $this->assertSame('Selesai Post Test', $cu->status);
        $this->assertSame($result, $cu->exam_result_post);
        $this->assertEquals(50, $cu->score_post);
        $this->assertSame(10, CourseUserQuestion::where('course_user_id', $cu->id)->count());
    }

    public function test_retake_is_offered_for_a_single_part_course_too()
    {
        $course = $this->course(20);
        $user = $this->user();
        $cu = $this->enrol($course, $user, 'Selesai Post Test');
        $cu->forceFill(['exam_result_post' => 'Tidak Lulus', 'not_pass' => 1])->save();

        $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId('repost').'&id='.$cu->id)->assertRedirect('mycourse/post?id='.$cu->id);
        $this->assertSame('Post Test', $cu->fresh()->status);
    }
}

