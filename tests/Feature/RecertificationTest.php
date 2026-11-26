<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserSurvey;
use App\Models\Quiz;
use App\Models\Reference;
use App\Models\Survey;
use App\Models\User;
use App\Services\Learning\Recertification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Courses that must be taken again every N months: "Wajib Diulang" badge,
 * "Ambil Ulang" as a new enrolment, old certificates left untouched.
 */
class RecertificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    private function course(?int $months = null, string $type = 'One'): Course
    {
        $course = Course::forceCreate([
            'title' => 'SMKPO Dasar', 'type' => $type, 'order' => 1, 'published_at' => now(),
            'recertification_months' => $months, 'recertification_activated_at' => $months ? now() : null,
        ]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 5]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 5]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Materi', 'order' => 1]);

        return $course;
    }

    private function certified(Course $course, User $user, string $feedbackAt, string $number, array $extra = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge([
            'course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai',
            'certificate' => true, 'certificate_number' => $number, 'feedback_at' => $feedbackAt,
            'exam_result_post' => 'Lulus', 'created_at' => $feedbackAt,
        ], $extra));
    }

    /** Post Test passed, then the feedback form issues the certificate. */
    private function giveFeedback(User $user, CourseUser $cu)
    {
        $cu->forceFill(['status' => 'Selesai Post Test', 'exam_result_post' => 'Lulus'])->save();
        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertOk();
        $rows = CourseUserSurvey::where('course_user_id', $cu->id)->get();

        return $this->as($user)->post('/mycourse/survey_submit', [
            'id' => $cu->id,
            'poin' => $rows->mapWithKeys(fn ($r) => [$r->id => 5])->all(),
            'feedback' => 'Bagus',
        ]);
    }

    private function adminUpdate(User $admin, Course $course, array $fields)
    {
        $category = Reference::forceCreate(['type' => 'Kategori Pembelajaran', 'label' => 'Umum', 'order' => 1]);

        return $this->as($admin)->post('/master/course/update', array_merge([
            'id' => $course->id, 'order' => 1, 'title' => $course->title, 'description' => 'Deskripsi',
            'type' => $course->type, 'category_id' => $category->id, 'lesson_hours' => 2,
        ], $fields));
    }

    public function test_due_date_is_feedback_date_plus_n_months()
    {
        $user = $this->user();
        $course = $this->course(3);
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai Post Test']);

        $this->giveFeedback($user, $cu)->assertRedirect('mycourse/finished?id='.$cu->id);

        $cu->refresh();
        $this->assertSame(
            Carbon::parse($cu->feedback_at)->addMonthsNoOverflow(3)->toDateTimeString(),
            $cu->recertify_due_at->toDateTimeString()
        );
    }

    public function test_month_end_does_not_overflow()
    {
        $this->assertSame('2027-02-28', Recertification::dueDate('2027-01-31 10:00:00', 1)->toDateString());
        $this->assertSame('2028-02-29', Recertification::dueDate('2027-11-30 10:00:00', 3)->toDateString());
    }

    public function test_no_due_date_when_the_course_is_not_recurring()
    {
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $this->course()->id, 'user_id' => $user->id, 'status' => 'Selesai Post Test']);

        $this->giveFeedback($user, $cu);

        $this->assertNotNull($cu->fresh()->certificate_number);
        $this->assertNull($cu->fresh()->recertify_due_at);
    }

    public function test_switching_on_counts_existing_certificates_from_the_activation_date()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $admin = $this->user('Admin');
        $user = $this->user();
        $course = $this->course();
        $old = $this->certified($course, $user, '2025-01-10 08:00:00', '001/PINTERSMKPO/DITWASDAR PO BPOM/2025');

        $this->adminUpdate($admin, $course, ['recertification_required' => '1', 'recertification_months' => 3])
            ->assertRedirect('master/course/index');

        $course->refresh();
        $this->assertSame(3, $course->recertification_months);
        $this->assertSame('2026-11-26', $course->recertification_activated_at->toDateString());
        $old->refresh();
        $this->assertSame('2027-02-26', $old->recertify_due_at->toDateString());
        // Not due on the day it is switched on.
        $this->assertFalse(Recertification::state($old->load('course'))['due']);
        $this->assertSame('001/PINTERSMKPO/DITWASDAR PO BPOM/2025', $old->certificate_number);

        Carbon::setTestNow('2027-02-26 00:00:01');
        $this->assertTrue(Recertification::state($old->fresh('course'))['due']);
    }

    public function test_changing_n_keeps_stored_dates_and_switching_off_hides_the_badge()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $admin = $this->user('Admin');
        $user = $this->user();
        $course = $this->course(3);
        $cu = $this->certified($course, $user, '2026-06-01 08:00:00', '002/PINTERSMKPO/DITWASDAR PO BPOM/2026', ['recertify_due_at' => '2026-09-01 08:00:00']);
        $this->assertTrue(Recertification::state($cu->fresh('course'))['due']);

        $this->adminUpdate($admin, $course, ['recertification_required' => '1', 'recertification_months' => 12]);
        $this->assertSame('2026-09-01', $cu->fresh()->recertify_due_at->toDateString());

        $this->adminUpdate($admin, $course, ['recertification_required' => '0', 'recertification_months' => '']);
        $this->assertNull($course->fresh()->recertification_months);
        $this->assertFalse(Recertification::state($cu->fresh('course'))['due']);
        $this->as($user)->get('/mycertificate/index')->assertOk()->assertDontSee('Wajib Diulang')->assertDontSee('Ambil Ulang');
    }

    public function test_a_form_without_the_field_keeps_the_setting()
    {
        $admin = $this->user('Admin');
        $course = $this->course(6);

        $this->adminUpdate($admin, $course, [])->assertRedirect('master/course/index');

        $this->assertSame(6, $course->fresh()->recertification_months);
    }

    public function test_months_are_validated()
    {
        $admin = $this->user('Admin');
        $course = $this->course();

        $this->adminUpdate($admin, $course, ['recertification_required' => '1', 'recertification_months' => 37])->assertSessionHasErrors('recertification_months');
        $this->adminUpdate($admin, $course, ['recertification_required' => '1', 'recertification_months' => ''])->assertSessionHasErrors('recertification_months');
        $this->assertNull($course->fresh()->recertification_months);
    }

    public function test_due_certificate_shows_badge_and_retake_creates_a_new_enrolment()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $user = $this->user();
        $course = $this->course(3);
        $old = $this->certified($course, $user, '2026-06-01 08:00:00', '004/PINTERSMKPO/DITWASDAR PO BPOM/2026', ['recertify_due_at' => '2026-09-01 08:00:00']);

        $this->as($user)->get('/mycourse/index')->assertOk()->assertSee('Wajib Diulang')->assertSee('Ambil Ulang');
        $this->as($user)->get('/mycertificate/index')->assertOk()->assertSee('Wajib Diulang')->assertSee('Ambil Ulang');

        $response = $this->as($user)->post('/course/retake', ['id' => getEncryptId($course->id)]);
        $new = CourseUser::where('course_id', $course->id)->where('user_id', $user->id)->where('id', '!=', $old->id)->first();
        $this->assertNotNull($new);
        $response->assertRedirect('mycourse/start?id='.$new->id);
        $this->assertSame('Belum Aktif', $new->status);
        $this->assertNull($new->certificate_number);

        // The old enrolment and certificate are untouched and still downloadable.
        $old->refresh();
        $this->assertSame('Selesai', $old->status);
        $this->assertSame('004/PINTERSMKPO/DITWASDAR PO BPOM/2026', $old->certificate_number);

        // A second request does not create another enrolment.
        $this->as($user)->post('/course/retake', ['id' => getEncryptId($course->id)])->assertSessionHas('failed');
        $this->assertSame(2, CourseUser::where('course_id', $course->id)->where('user_id', $user->id)->count());

        // The catalogue continues the newest enrolment.
        $this->as($user)->get('/course/add?id='.getEncryptId($course->id))->assertRedirect('mycourse/start?id='.$new->id);

        // Passing again issues a new number; the old one stays.
        $this->giveFeedback($user, $new->fresh())->assertRedirect('mycourse/finished?id='.$new->id);
        $new->refresh();
        $this->assertNotNull($new->certificate_number);
        $this->assertNotSame($old->certificate_number, $new->certificate_number);
        $this->assertSame('2027-02-26', $new->recertify_due_at->toDateString());
        $this->assertSame('004/PINTERSMKPO/DITWASDAR PO BPOM/2026', $old->fresh()->certificate_number);

        // Old certificate no longer "Wajib Diulang" once a newer one exists.
        $this->assertFalse(Recertification::state($old->fresh('course'))['due']);
        $this->as($user)->get('/mycertificate/index')->assertOk()->assertDontSee('Wajib Diulang')
            ->assertSee('004/PINTERSMKPO/DITWASDAR PO BPOM/2026')->assertSee($new->certificate_number);
    }

    public function test_retake_of_a_multi_part_course_creates_fresh_sub_course_rows()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $user = $this->user();
        $course = $this->course(3, 'Many');
        $sub1 = Course::forceCreate(['title' => 'Sub 1', 'type' => 'One', 'order' => 1, 'course_id' => $course->id]);
        $sub2 = Course::forceCreate(['title' => 'Sub 2', 'type' => 'One', 'order' => 2, 'course_id' => $course->id]);
        $old = $this->certified($course, $user, '2026-06-01 08:00:00', '005/PINTERSMKPO/DITWASDAR PO BPOM/2026', ['recertify_due_at' => '2026-09-01 08:00:00']);
        CourseUser::forceCreate(['course_id' => $sub1->id, 'user_id' => $user->id, 'course_user_id' => $old->id, 'status' => 'Selesai']);

        $this->as($user)->post('/course/retake', ['id' => getEncryptId($course->id)])->assertRedirect();

        $new = CourseUser::where('course_id', $course->id)->where('id', '!=', $old->id)->firstOrFail();
        $subs = CourseUser::where('course_user_id', $new->id)->orderBy('course_order')->get();
        $this->assertSame([$sub1->id, $sub2->id], $subs->pluck('course_id')->all());
        $this->assertSame(['Pembelajaran', 'Belum Aktif'], $subs->pluck('status')->all());
        $this->assertSame(1, CourseUser::where('course_user_id', $old->id)->count());
    }

    public function test_retake_is_refused_when_not_due()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $user = $this->user();
        $course = $this->course(3);
        $this->certified($course, $user, '2026-11-01 08:00:00', '006/PINTERSMKPO/DITWASDAR PO BPOM/2026', ['recertify_due_at' => '2027-02-01 08:00:00']);
        $notRecurring = $this->course();
        $this->certified($notRecurring, $user, '2025-01-01 08:00:00', '007/PINTERSMKPO/DITWASDAR PO BPOM/2025');

        $this->as($user)->post('/course/retake', ['id' => getEncryptId($course->id)])->assertSessionHas('failed');
        $this->as($user)->post('/course/retake', ['id' => getEncryptId($notRecurring->id)])->assertSessionHas('failed');
        $this->as($user)->get('/course/retake?id='.getEncryptId($course->id))->assertStatus(405);
        $this->assertSame(2, CourseUser::where('user_id', $user->id)->count());
        $this->as($user)->get('/mycourse/index')->assertOk()->assertDontSee('Wajib Diulang')->assertDontSee('Ambil Ulang');
    }

    public function test_viewing_a_finished_course_does_not_start_a_retake()
    {
        Carbon::setTestNow('2026-11-26 09:00:00');
        $user = $this->user();
        $course = $this->course(3);
        $old = $this->certified($course, $user, '2026-06-01 08:00:00', '008/PINTERSMKPO/DITWASDAR PO BPOM/2026', ['recertify_due_at' => '2026-09-01 08:00:00']);

        $this->as($user)->get('/course/add?id='.getEncryptId($course->id))->assertRedirect('mycourse/start?id='.$old->id);
        $this->as($user)->get('/course/view?id='.$course->id)->assertOk()->assertSee('Ambil Ulang');
        $this->assertSame(1, CourseUser::where('user_id', $user->id)->count());
    }
}
