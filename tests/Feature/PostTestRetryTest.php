<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserQuestion;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Survey;
use App\Models\User;
use App\Services\Exam\PostTestPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Post Test passing score and the per-training retake limit
 * (quizzes.max_retry, locked on course_users.post_test_max_retry).
 */
class PostTestRetryTest extends TestCase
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

    private function course(string $type = 'Many', ?int $maxRetry = null, int $scoreMin = 70, int $postTotal = 10, int $pool = 20): Course
    {
        $course = Course::forceCreate(['title' => 'Kursus Ulang', 'type' => $type, 'order' => 1]);
        for ($i = 1; $i <= $pool; $i++) {
            Question::forceCreate([
                'course_id' => $course->id,
                'type' => 'Pilihan Ganda',
                'label' => 'Soal '.$i,
                'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]),
                'correct_answer' => 1,
            ]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 10]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => $scoreMin, 'total_soal' => $postTotal, 'max_retry' => $maxRetry]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Materi', 'order' => 1]);

        return $course;
    }

    private function postQuiz(Course $course): Quiz
    {
        return Quiz::where('course_id', $course->id)->where('category', 'Post Test')->firstOrFail();
    }

    private function failed(Course $course, User $user, int $notPass): CourseUser
    {
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai Post Test']);
        $cu->forceFill(['exam_result_post' => 'Tidak Lulus', 'not_pass' => $notPass, 'score_post' => 40])->save();

        return $cu->fresh();
    }

    private function resultPage(User $user, CourseUser $cu)
    {
        return $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$this->postQuiz($cu->course)->id);
    }

    private function act(User $user, CourseUser $cu, string $act)
    {
        return $this->as($user)->get('/mycourse/not_pass?act='.getEncryptId($act).'&id='.$cu->id);
    }

    public function test_the_limit_is_locked_on_the_enrolment_when_the_training_starts()
    {
        $course = $this->course('Many', 3);
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $this->user()->id, 'status' => 'Belum Aktif']);
        $this->assertSame(3, (int) $cu->fresh()->post_test_max_retry);

        // Sub-course rows do not carry the limit.
        $sub = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $cu->user_id, 'course_user_id' => $cu->id, 'status' => 'Belum Aktif']);
        $this->assertNull($sub->fresh()->post_test_max_retry);

        // No value on the quiz: the default.
        $plain = $this->course('Many');
        $other = CourseUser::forceCreate(['course_id' => $plain->id, 'user_id' => $cu->user_id, 'status' => 'Belum Aktif']);
        $this->assertSame(PostTestPolicy::DEFAULT_MAX_RETRY, (int) $other->fresh()->post_test_max_retry);
    }

    public static function attempts(): array
    {
        // [max retry, failures so far, expected action]
        return [
            'default 2, first failure' => [2, 1, 'repost'],
            'default 2, second failure' => [2, 2, 'repost'],
            'default 2, third failure' => [2, 3, 'restart'],
            'no retake, first failure' => [0, 1, 'restart'],
            'one retake, second failure' => [1, 2, 'restart'],
        ];
    }

    #[DataProvider('attempts')]
    public function test_result_page_and_actions_follow_the_limit(int $maxRetry, int $notPass, string $expected)
    {
        $course = $this->course('Many', $maxRetry);
        $user = $this->user();
        $cu = $this->failed($course, $user, $notPass);

        $page = $this->resultPage($user, $cu)->assertOk()->assertSee('Tidak Lulus');
        $other = $expected === 'repost' ? 'restart' : 'repost';
        $page->assertSee($expected === 'repost' ? 'Post Test Ulang' : 'Pelatihan Ulang Dari Tahap Awal (Pre Test)');

        // The other action is refused and nothing changes.
        $this->act($user, $cu, $other)->assertRedirect('mycourse/start?id='.$cu->id)->assertSessionHas('failed');
        $this->assertSame('Selesai Post Test', $cu->fresh()->status);

        $this->act($user, $cu, $expected)->assertRedirect($expected === 'repost' ? 'mycourse/post?id='.$cu->id : 'mycourse/pre?id='.$cu->id);
        $cu->refresh();
        $this->assertSame($expected === 'repost' ? 'Post Test' : 'Pre Test', $cu->status);
        $this->assertSame($expected === 'repost' ? $notPass : 0, (int) $cu->not_pass);
    }

    public function test_the_result_page_shows_the_retakes_left()
    {
        $course = $this->course('Many', 2);
        $user = $this->user();

        $this->resultPage($user, $this->failed($course, $user, 1))
            ->assertSee('Anda masih memiliki 2 dari 2 kesempatan Post Test ulang (percobaan 1 dari 3)');
        $this->resultPage($user, $this->failed($course, $user, 2))
            ->assertSee('Anda masih memiliki 1 dari 2 kesempatan Post Test ulang (percobaan 2 dari 3)');
        $this->resultPage($user, $this->failed($course, $user, 3))
            ->assertSee('Kesempatan Post Test ulang Anda sudah habis.');

        $none = $this->course('Many', 0);
        $this->resultPage($user, $this->failed($none, $user, 1))
            ->assertSee('Pelatihan ini tidak menyediakan Post Test ulang.')
            ->assertDontSee('mc-retry__dot', false);
    }

    public function test_a_change_by_the_admin_applies_from_the_next_round()
    {
        $course = $this->course('Many', 2);
        $user = $this->user();
        $cu = $this->failed($course, $user, 2);

        // Lowered while the participant is in the middle of the round: still allowed.
        $this->postQuiz($course)->forceFill(['max_retry' => 0])->save();
        $this->act($user, $cu, 'repost')->assertRedirect('mycourse/post?id='.$cu->id);

        // Pelatihan Ulang starts a new round with the current setting.
        $cu->refresh()->forceFill(['status' => 'Selesai Post Test', 'exam_result_post' => 'Tidak Lulus', 'not_pass' => 3])->save();
        $this->act($user, $cu, 'restart')->assertRedirect('mycourse/pre?id='.$cu->id);
        $this->assertSame(0, (int) $cu->fresh()->post_test_max_retry);
    }

    public function test_a_failed_single_part_course_offers_the_retake_and_no_certificate()
    {
        $course = $this->course('One', 2);
        $user = $this->user();
        $cu = $this->failed($course, $user, 1);

        $this->resultPage($user, $cu)->assertSee('Post Test Ulang')->assertDontSee('Berikan Feedback Pelatihan');
        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertRedirect();
        $this->as($user)->post('/mycourse/survey_submit', ['id' => $cu->id, 'poin' => [], 'feedback' => 'x'])->assertForbidden();
        $this->assertNull($cu->fresh()->certificate_number);
    }

    public function test_a_score_equal_to_the_minimum_passes()
    {
        $this->assertTrue(PostTestPolicy::passed(70, 70));
        $this->assertFalse(PostTestPolicy::passed(69.99, 70));
        $this->assertTrue(PostTestPolicy::passed((100 / 3) * 3 - 1e-9, 100));
    }

    public function test_a_perfect_score_passes_when_100_is_not_divisible_by_the_number_of_questions()
    {
        $course = $this->course('One', 2, 100, 3, 3);
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Pembelajaran']);
        $quiz = $this->postQuiz($course);
        \App\Services\Exam\QuestionDraw::ensure($cu, $quiz, $course->id, $user->id);
        $cu->forceFill(['status' => 'Post Test'])->save();

        foreach (CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->orderBy('order')->get() as $item) {
            $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'quiz_time' => 100]);
        }

        $cu->refresh();
        $this->assertSame('Selesai Post Test', $cu->status);
        $this->assertSame('Lulus', $cu->exam_result_post);
        $this->assertSame(0, (int) $cu->not_pass);
    }

    public function test_quiz_form_validates_and_stores_the_limit_for_the_post_test_only()
    {
        $course = Course::forceCreate(['title' => 'Kursus Master', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Admin');
        $url = '/master/course/'.$course->id.'/quiz/store';
        $form = ['title' => 'Post', 'category' => 'Post Test', 'duration' => 10, 'score_min' => 70, 'total_soal' => 5, 'max_retry' => 3];

        $this->as($admin)->post($url, ['score_min' => 101] + $form)->assertSessionHasErrors('score_min');
        $this->as($admin)->post($url, ['score_min' => -1] + $form)->assertSessionHasErrors('score_min');
        $this->as($admin)->post($url, ['max_retry' => PostTestPolicy::MAX_RETRY_LIMIT + 1] + $form)->assertSessionHasErrors('max_retry');
        $this->as($admin)->post($url, ['max_retry' => -1] + $form)->assertSessionHasErrors('max_retry');
        $this->as($admin)->post($url, ['max_retry' => ''] + $form)->assertSessionHasErrors('max_retry');
        $this->assertSame(0, Quiz::where('course_id', $course->id)->count());

        $this->as($admin)->post($url, $form)->assertRedirect();
        $this->assertSame(3, (int) $this->postQuiz($course)->max_retry);

        // Pre Test: the field is not used.
        $this->as($admin)->post($url, ['category' => 'Pre Test', 'score_min' => 0, 'max_retry' => 99] + $form)->assertRedirect();
        $this->assertNull(Quiz::where('course_id', $course->id)->where('category', 'Pre Test')->value('max_retry'));

        $post = $this->postQuiz($course);
        $this->as($admin)->post('/master/course/'.$course->id.'/quiz/update', ['id' => $post->id, 'max_retry' => 0] + $form)->assertRedirect();
        $this->assertSame(0, (int) $post->fresh()->max_retry);
        $this->as($admin)->get('/master/course/'.$course->id.'/quiz/edit?id='.$post->id)->assertOk()->assertSee('Maksimal Post Test ulang');
    }

    public function test_a_single_part_enrolment_left_in_feedback_with_a_failed_post_test_gets_the_retake()
    {
        // Sent to the feedback form by the old rule, before the passing rule applied to "1 Materi".
        $course = $this->course('One', 2);
        $user = $this->user();
        $cu = $this->failed($course, $user, 1);
        $cu->forceFill(['status' => 'Feedback'])->save();
        $result = 'mycourse/exam_result?id='.$cu->id.'&quiz_id='.$this->postQuiz($course)->id;

        $this->as($user)->get('/mycourse/start?id='.$cu->id)->assertRedirect($result);
        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertRedirect($result);
        $this->as($user)->post('/mycourse/survey_submit', ['id' => $cu->id, 'poin' => [], 'feedback' => 'x'])->assertForbidden();
        $this->resultPage($user, $cu)->assertSee('Post Test Ulang')->assertDontSee('Berikan Feedback Pelatihan');

        $this->act($user, $cu, 'repost')->assertRedirect('mycourse/post?id='.$cu->id);
        $this->assertSame('Post Test', $cu->fresh()->status);
        $this->assertNull($cu->fresh()->certificate_number);
    }

    public function test_feedback_after_a_passed_post_test_is_unchanged()
    {
        foreach (['One', 'Many'] as $type) {
            $course = $this->course($type, 2);
            $user = $this->user();
            $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Feedback']);
            $cu->forceFill(['exam_result_post' => 'Lulus', 'score_post' => 90])->save();

            $this->as($user)->get('/mycourse/start?id='.$cu->id)->assertRedirect('mycourse/survey?id='.$cu->id);
            $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertOk();
            $this->act($user, $cu, 'repost')->assertSessionHas('failed');
        }
    }

    public function test_a_certificate_already_issued_with_a_failed_post_test_is_untouched()
    {
        $course = $this->course('One', 2);
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai']);
        $cu->forceFill(['exam_result_post' => 'Tidak Lulus', 'not_pass' => 1, 'certificate' => true, 'certificate_number' => '001/X/2026'])->save();

        $this->act($user, $cu, 'repost')->assertSessionHas('failed');
        $this->act($user, $cu, 'restart')->assertSessionHas('failed');
        $this->as($user)->get('/mycourse/start?id='.$cu->id)->assertRedirect('mycourse/finished?id='.$cu->id);
        $this->assertSame('001/X/2026', $cu->fresh()->certificate_number);
        $this->assertSame('Selesai', $cu->fresh()->status);
    }
}
