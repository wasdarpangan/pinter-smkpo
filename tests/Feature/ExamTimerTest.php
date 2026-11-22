<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserQuestion;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The exam time is kept by the server: it starts when the exam is first opened,
 * the browser can only shorten it, and answers after the deadline are refused.
 */
class ExamTimerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        $this->freezeSecond();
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
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(): Course
    {
        $course = Course::forceCreate(['title' => 'Kursus Timer', 'type' => 'One', 'order' => 1]);
        for ($i = 1; $i <= 10; $i++) {
            Question::forceCreate([
                'course_id' => $course->id,
                'type' => 'Pilihan Ganda',
                'label' => 'Soal '.$i,
                'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]),
                'correct_answer' => 1,
            ]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 5]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 5]);

        return $course;
    }

    private function startPreTest(): array
    {
        $course = $this->course();
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Belum Aktif']);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertOk()->assertViewHas('remaining_time', 600);

        return [$user, $cu->fresh(), Quiz::where('course_id', $course->id)->where('category', 'Pre Test')->firstOrFail()];
    }

    private function firstQuestion(CourseUser $cu): CourseUserQuestion
    {
        return CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->firstOrFail();
    }

    public function test_the_deadline_is_set_when_the_exam_is_first_opened()
    {
        [$user, $cu] = $this->startPreTest();

        $this->assertSame(now()->addSeconds(600)->getTimestamp(), $cu->pre_deadline_at->getTimestamp());
        $this->assertSame(600, (int) $cu->time_pre);

        // Reopening later does not restart the clock.
        $this->travel(100)->seconds();
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertViewHas('remaining_time', 500);
        $this->assertSame(500, (int) $cu->fresh()->time_pre);
    }

    public function test_the_browser_cannot_add_time()
    {
        [$user, $cu] = $this->startPreTest();
        $this->travel(120)->seconds();

        foreach ([600, 99999] as $value) {
            $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Pre Test', 'time' => $value])
                ->assertJson(['status' => 'OK', 'remaining' => 480]);
        }
        $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $this->firstQuestion($cu)->id, 'option' => 1, 'quiz_time' => 9999]);

        $cu->refresh();
        $this->assertSame(480, (int) $cu->time_pre);
        $this->assertSame(now()->addSeconds(480)->getTimestamp(), $cu->pre_deadline_at->getTimestamp());
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertViewHas('remaining_time', 480);
    }

    public function test_a_lower_time_from_the_browser_shortens_the_exam()
    {
        [$user, $cu] = $this->startPreTest();

        $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Pre Test', 'time' => 300])
            ->assertJson(['status' => 'OK', 'remaining' => 300]);
        $this->as($user)->get('/mycourse/pre?id='.$cu->id)->assertViewHas('remaining_time', 300);
    }

    public function test_time_updates_only_apply_to_the_exam_in_progress()
    {
        [$user, $cu] = $this->startPreTest();

        $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Post Test', 'time' => 5])
            ->assertJson(['status' => 'ERROR']);
        $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Lainnya', 'time' => 5])
            ->assertJson(['status' => 'ERROR']);
        $cu->refresh();
        $this->assertNull($cu->time_post);
        $this->assertNull($cu->post_deadline_at);
    }

    public function test_answers_after_the_deadline_are_refused_and_the_exam_ends()
    {
        [$user, $cu, $quiz] = $this->startPreTest();
        $item = $this->firstQuestion($cu);

        // Within the grace period after the deadline the answer still counts.
        $this->travel(605)->seconds();
        $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'quiz_time' => 600])
            ->assertRedirect('mycourse/pre?id='.$cu->id.'&order=2');
        $this->assertSame(1, (int) $item->fresh()->user_answer);

        $second = CourseUserQuestion::where('course_user_id', $cu->id)->where('order', 2)->firstOrFail();
        $this->travel(30)->seconds();
        $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $second->id, 'option' => 1, 'quiz_time' => 600])
            ->assertRedirect('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)
            ->assertSessionHas('failed');
        $this->assertNull($second->fresh()->user_answer);

        $cu->refresh();
        $this->assertSame('Selesai Pre Test', $cu->status);
        $this->assertEquals(20, $cu->score_pre);
        $this->assertSame(0, (int) $cu->time_pre);
    }

    public function test_a_normal_exam_is_not_affected()
    {
        [$user, $cu, $quiz] = $this->startPreTest();

        foreach (CourseUserQuestion::where('course_user_id', $cu->id)->orderBy('order')->get() as $item) {
            $this->travel(20)->seconds();
            $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Pre Test', 'time' => 600 - 20 * $item->order + 1])
                ->assertJson(['status' => 'OK']);
            $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'quiz_time' => 600 - 20 * $item->order + 1]);
        }

        $cu->refresh();
        $this->assertSame('Selesai Pre Test', $cu->status);
        $this->assertEquals(100, $cu->score_pre);
        $this->assertSame(500, (int) $cu->time_pre);
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)->assertOk();
    }

    public function test_the_timer_submit_ends_the_exam()
    {
        [$user, $cu, $quiz] = $this->startPreTest();
        $this->travel(600)->seconds();

        $this->as($user)->post('/mycourse/auto_submit', ['id' => $cu->id, 'quiz_id' => $quiz->id, 'time' => 0])->assertJson(['status' => true]);
        $cu->refresh();
        $this->assertSame('Selesai Pre Test', $cu->status);
        $this->assertSame(0, (int) $cu->time_pre);
    }

    public function test_an_exam_running_before_the_update_keeps_its_remaining_time()
    {
        $course = $this->course();
        $user = $this->user();
        // Opened before deadlines existed: 250 seconds left, no deadline stored.
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Pre Test', 'time_pre' => 250]);

        $this->as($user)->post('/mycourse/remaining_time_update', ['id' => $cu->id, 'category' => 'Pre Test', 'time' => 900])
            ->assertJson(['status' => 'OK', 'remaining' => 250]);
        $this->assertSame(now()->addSeconds(250)->getTimestamp(), $cu->fresh()->pre_deadline_at->getTimestamp());
    }

    public function test_a_post_test_retake_gets_a_new_deadline()
    {
        $course = Course::forceCreate(['title' => 'Kursus Ulang', 'type' => 'Many', 'order' => 1]);
        $user = $this->user();
        $cu = CourseUser::forceCreate([
            'course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai Post Test',
            'exam_result_post' => 'Tidak Lulus', 'not_pass' => 1, 'time_post' => 0, 'post_deadline_at' => now()->subHour(),
        ]);

        $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId('repost').'&id='.$cu->id);

        $cu->refresh();
        $this->assertSame('Post Test', $cu->status);
        $this->assertNull($cu->time_post);
        $this->assertNull($cu->post_deadline_at);
    }
}
