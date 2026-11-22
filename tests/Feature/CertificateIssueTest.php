<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserSurvey;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The certificate is issued by the feedback form (mycourse/survey_submit) and
 * only after the Post Test: never straight from enrolment or a step before it.
 */
class CertificateIssueTest extends TestCase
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
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(string $type = 'One'): Course
    {
        $course = Course::forceCreate(['title' => 'Kursus Sertifikat', 'type' => $type, 'order' => 1, 'published_at' => now()]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Materi', 'order' => 1]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Pengajar', 'order' => 2]);

        return $course;
    }

    private function enrol(Course $course, User $user, string $status, array $extra = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge(['course_id' => $course->id, 'user_id' => $user->id, 'status' => $status], $extra));
    }

    /** Rating rows as the survey page creates them. */
    private function surveyRows(CourseUser $cu)
    {
        foreach (Survey::where('course_id', $cu->course_id)->orderBy('order')->get() as $survey) {
            CourseUserSurvey::forceCreate(['course_user_id' => $cu->id, 'survey_id' => $survey->id]);
        }

        return CourseUserSurvey::where('course_user_id', $cu->id)->orderBy('created_at')->get();
    }

    private function payload(CourseUser $cu, $rows, int $poin = 5): array
    {
        $poins = [];
        foreach ($rows as $row) {
            $poins[$row->id] = $poin;
        }

        return ['id' => $cu->id, 'poin' => $poins, 'feedback' => 'Bagus'];
    }

    public static function statusesBeforeFeedback(): array
    {
        return [
            'Belum Aktif' => ['Belum Aktif'],
            'Pre Test' => ['Pre Test'],
            'Selesai Pre Test' => ['Selesai Pre Test'],
            'Pembelajaran' => ['Pembelajaran'],
            'Kuis' => ['Kuis'],
            'Post Test' => ['Post Test'],
            'Selesai' => ['Selesai'],
        ];
    }

    #[DataProvider('statusesBeforeFeedback')]
    public function test_no_certificate_before_the_feedback_step(string $status)
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(), $user, $status);
        $rows = $this->surveyRows($cu);

        $this->as($user)->post('/mycourse/survey_submit', $this->payload($cu, $rows))->assertForbidden();

        $cu->refresh();
        $this->assertSame($status, $cu->status);
        $this->assertFalse((bool) $cu->certificate);
        $this->assertNull($cu->certificate_number);
        $this->assertSame(0, CourseUserSurvey::where('course_user_id', $cu->id)->where('poin', '>', 0)->count());
    }

    public function test_a_failed_post_test_of_a_multi_part_course_gives_no_certificate()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course('Many'), $user, 'Selesai Post Test', ['exam_result_post' => 'Tidak Lulus', 'not_pass' => 1]);
        $rows = $this->surveyRows($cu);

        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertRedirect();
        $this->as($user)->post('/mycourse/survey_submit', $this->payload($cu, $rows))->assertForbidden();
        $this->assertNull($cu->fresh()->certificate_number);
    }

    public function test_feedback_after_the_post_test_issues_the_certificate()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(), $user, 'Selesai Post Test', ['exam_result_post' => 'Lulus']);

        // The survey page creates the rating rows and moves the status to Feedback.
        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertOk();
        $this->assertSame('Feedback', $cu->fresh()->status);
        $rows = CourseUserSurvey::where('course_user_id', $cu->id)->orderBy('created_at')->get();
        $this->assertCount(2, $rows);

        $payload = $this->payload($cu, $rows);
        $payload['poin'][$rows[1]->id] = 4;
        $this->as($user)->post('/mycourse/survey_submit', $payload)->assertRedirect('mycourse/finished?id='.$cu->id);

        $cu->refresh();
        $this->assertSame('Selesai', $cu->status);
        $this->assertTrue((bool) $cu->certificate);
        $this->assertSame('001/PINTERSMKPO/DITWASDAR PO BPOM/'.date('Y'), $cu->certificate_number);
        $this->assertEquals(4.5, $cu->rating);
        $this->assertEquals(5, $rows[0]->fresh()->poin);
        $this->assertEquals(4, $rows[1]->fresh()->poin);

        // Submitting again neither changes the certificate nor takes a new number.
        $this->as($user)->post('/mycourse/survey_submit', $payload)->assertForbidden();
        $this->assertSame('001/PINTERSMKPO/DITWASDAR PO BPOM/'.date('Y'), $cu->fresh()->certificate_number);
    }

    public function test_ratings_must_be_complete_valid_and_belong_to_the_enrolment()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(), $user, 'Feedback');
        $rows = $this->surveyRows($cu);
        $other = $this->enrol($this->course(), $this->user(), 'Feedback');
        $foreign = $this->surveyRows($other)->first();

        // A rating row of someone else's enrolment.
        $payload = $this->payload($cu, $rows);
        $payload['poin'][$foreign->id] = 5;
        $this->as($user)->post('/mycourse/survey_submit', $payload)->assertNotFound();
        $this->assertEquals(0, $foreign->fresh()->poin);

        // Out of range, not a number, missing.
        foreach ([9, 0, 'abc', ''] as $value) {
            $payload = $this->payload($cu, $rows);
            $payload['poin'][$rows[0]->id] = $value;
            $this->as($user)->post('/mycourse/survey_submit', $payload)->assertSessionHas('failed');
        }
        $payload = $this->payload($cu, $rows);
        unset($payload['poin'][$rows[1]->id]);
        $this->as($user)->post('/mycourse/survey_submit', $payload)->assertSessionHas('failed');
        $this->as($user)->post('/mycourse/survey_submit', ['id' => $cu->id, 'poin' => 'x', 'feedback' => 'Bagus'])->assertSessionHas('failed');

        // Feedback text is required.
        $payload = $this->payload($cu, $rows);
        $payload['feedback'] = '';
        $this->as($user)->post('/mycourse/survey_submit', $payload)->assertSessionHasErrors('feedback');

        $cu->refresh();
        $this->assertSame('Feedback', $cu->status);
        $this->assertNull($cu->certificate_number);
        $this->assertSame(0, CourseUserSurvey::where('course_user_id', $cu->id)->where('poin', '>', 0)->count());
    }

    public function test_another_participant_cannot_submit_the_feedback()
    {
        $owner = $this->user();
        $cu = $this->enrol($this->course(), $owner, 'Feedback');
        $rows = $this->surveyRows($cu);

        $this->as($this->user())->post('/mycourse/survey_submit', $this->payload($cu, $rows))->assertForbidden();
        $this->assertNull($cu->fresh()->certificate_number);
    }
}
