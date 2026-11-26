<?php

namespace Tests\Feature;

use App\Models\Apps;
use App\Models\LogActivity;
use App\Models\User;
use App\Services\Security\PasswordExpiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Masa berlaku password: a password older than the configured number of months,
 * or one set/reset by an admin, must be changed by the owner before any other
 * page opens (AuthSession). An admin "logged in as" the user is not held.
 */
class PasswordExpiryTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Baru#12345';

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

    private function user(string $role = 'Peserta', array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function as(User $user, array $extra = [])
    {
        return $this->withSession(array_merge([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ], $extra));
    }

    private function setExpiryMonths(int $months): void
    {
        Apps::query()->update(['password_expiry_months' => $months]);
        app(PasswordExpiry::class)->refresh();
    }

    private function changePasswordPayload(): array
    {
        return [
            'password' => 'password',
            'new_password' => self::NEW_PASSWORD,
            'new_password_confirmation' => self::NEW_PASSWORD,
        ];
    }

    // ------------------------------------------------------------ enforcement

    public function test_an_expired_password_redirects_every_page_to_the_change_form()
    {
        $this->setExpiryMonths(6);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(7)]);

        $this->as($user)->get('/dashboard')->assertRedirect('profile/password');
        $this->as($user)->get('/mycourse/index')->assertRedirect('profile/password');
        $this->as($user)->get('/profile/index')->assertRedirect('profile/password');
    }

    public function test_the_change_form_explains_the_expiry_and_offers_logout()
    {
        $this->setExpiryMonths(6);
        $user = $this->user('Peserta', ['password_changed_at' => '2026-05-20 08:00:00']);
        Carbon::setTestNow('2026-11-26 09:00:00');

        $this->as($user)->get('/profile/password')
            ->assertOk()
            ->assertSee('Password Anda sudah kedaluwarsa')
            ->assertSee('6 bulan')
            ->assertSee('20 Mei 2026')
            ->assertSee('Keluar');
    }

    public function test_a_password_that_is_not_expired_passes()
    {
        $this->setExpiryMonths(6);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(5)]);

        $this->as($user)->get('/profile/index')->assertOk();
    }

    public function test_setting_zero_disables_expiry()
    {
        $this->setExpiryMonths(0);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subYears(5)]);

        $this->as($user)->get('/profile/index')->assertOk();
    }

    public function test_an_account_without_a_recorded_change_is_not_locked_out()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta');
        User::whereKey($user->id)->update(['password_changed_at' => null]);

        $this->as($user)->get('/profile/index')->assertOk();
    }

    public function test_new_accounts_record_the_password_age_at_creation()
    {
        $this->assertNotNull($this->user()->password_changed_at);
    }

    public function test_months_are_added_without_overflow_at_month_end()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => '2027-01-31 10:00:00']);
        $expiry = app(PasswordExpiry::class);

        $this->assertSame('2027-02-28 10:00:00', $expiry->expiresAt($user)->format('Y-m-d H:i:s'));

        Carbon::setTestNow('2027-02-28 09:59:00');
        $this->assertFalse($expiry->isExpired($user));

        Carbon::setTestNow('2027-02-28 10:00:00');
        $this->assertTrue($expiry->isExpired($user));
    }

    public function test_every_role_is_held()
    {
        $this->setExpiryMonths(3);

        foreach (['Peserta', 'Admin', 'Super Admin'] as $role) {
            $user = $this->user($role, ['password_changed_at' => now()->subMonths(4)]);
            $this->as($user)->get('/dashboard')->assertRedirect('profile/password');
        }
    }

    public function test_an_ajax_request_gets_a_json_403()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);

        $this->as($user)->getJson('/dashboard')
            ->assertForbidden()
            ->assertJson(['message' => 'Silakan ganti password Anda terlebih dahulu.']);
    }

    private function examEnrolment(User $user, array $attributes): \App\Models\CourseUser
    {
        $course = \App\Models\Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);

        return \App\Models\CourseUser::forceCreate(array_merge(['course_id' => $course->id, 'user_id' => $user->id], $attributes));
    }

    public function test_an_exam_in_progress_is_finished_before_the_change_is_enforced()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);
        $cu = $this->examEnrolment($user, ['status' => 'Post Test', 'post_deadline_at' => now()->addMinutes(10)]);

        // Requests of the running exam pass the password check.
        $page = $this->as($user)->get('/mycourse/post?id='.$cu->id);
        $this->assertNotSame(url('profile/password'), $page->headers->get('Location'));
        $timer = $this->as($user)->postJson('/mycourse/remaining_time_update', ['id' => $cu->id]);
        $this->assertNotSame('Silakan ganti password Anda terlebih dahulu.', $timer->json('message'));

        // Other pages are still held.
        $this->as($user)->get('/dashboard')->assertRedirect('profile/password');

        // Once the exam is finished, its pages are held too.
        $cu->forceFill(['status' => 'Selesai Post Test'])->save();
        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertRedirect('profile/password');
        $this->as($user)->postJson('/mycourse/remaining_time_update', ['id' => $cu->id])->assertForbidden();
    }

    public function test_an_abandoned_exam_does_not_put_off_the_change()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);
        // Still "Post Test", but the time ran out long ago.
        $cu = $this->examEnrolment($user, ['status' => 'Post Test', 'post_deadline_at' => now()->subHour()]);

        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertRedirect('profile/password');
        $this->as($user)->postJson('/mycourse/auto_submit', ['id' => $cu->id])->assertForbidden();

        // An exam status without a started timer is not running either.
        $cu->forceFill(['post_deadline_at' => null])->save();
        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertRedirect('profile/password');
    }

    public function test_a_running_exam_does_not_open_other_enrolments()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);
        $this->examEnrolment($user, ['status' => 'Post Test', 'post_deadline_at' => now()->addMinutes(10)]);
        $other = $this->examEnrolment($user, ['status' => 'Belum Aktif']);

        $this->as($user)->get('/mycourse/pre?id='.$other->id)->assertRedirect('profile/password');
        $this->as($user)->get('/mycourse/pre')->assertRedirect('profile/password');
        $this->as($user)->get('/mycourse/pre?id=not-a-uuid')->assertRedirect('profile/password');

        // Nor the running exam of another user.
        $stranger = $this->user('Peserta');
        $theirs = $this->examEnrolment($stranger, ['status' => 'Post Test', 'post_deadline_at' => now()->addMinutes(10)]);
        $this->as($user)->get('/mycourse/post?id='.$theirs->id)->assertRedirect('profile/password');
    }

    public function test_a_reset_by_an_admin_is_also_deferred_only_for_the_running_exam()
    {
        $user = $this->user('Peserta', ['must_change_password' => true]);
        $cu = $this->examEnrolment($user, ['status' => 'Pre Test', 'pre_deadline_at' => now()->addMinutes(5)]);
        $other = $this->examEnrolment($user, ['status' => 'Belum Aktif']);

        $page = $this->as($user)->get('/mycourse/pre?id='.$cu->id);
        $this->assertNotSame(url('profile/password'), $page->headers->get('Location'));
        $this->as($user)->get('/mycourse/pre?id='.$other->id)->assertRedirect('profile/password');
    }

    /** A Post Test in progress with 3 drawn questions, as the exam page leaves it. */
    private function runningPostTest(User $user): array
    {
        $course = \App\Models\Course::forceCreate(['title' => 'Kursus Ujian', 'type' => 'One', 'order' => 1]);
        for ($i = 1; $i <= 3; $i++) {
            \App\Models\Question::forceCreate([
                'course_id' => $course->id, 'type' => 'Pilihan Ganda', 'label' => 'Soal '.$i,
                'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]),
                'correct_answer' => 1,
            ]);
        }
        $quiz = \App\Models\Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 3, 'max_retry' => 2]);
        $cu = \App\Models\CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Post Test', 'post_deadline_at' => now()->addMinutes(10)]);
        \App\Services\Exam\QuestionDraw::ensure($cu, $quiz, $course->id, $user->id);

        return [$cu, $quiz];
    }

    private function finishExam(User $user, \App\Models\CourseUser $cu, \App\Models\Quiz $quiz)
    {
        $response = null;
        foreach (\App\Models\CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->orderBy('order')->get() as $item) {
            $response = $this->as($user)->post('/mycourse/answer_save', ['cu_id' => $cu->id, 'cuq_id' => $item->id, 'option' => 1, 'quiz_time' => 100]);
        }

        return $response;
    }

    public function test_the_result_of_the_exam_just_finished_shows_with_a_reminder()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);
        [$cu, $quiz] = $this->runningPostTest($user);

        $result = 'mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id;
        $this->finishExam($user, $cu, $quiz)->assertRedirect($result);
        $this->assertSame('Selesai Post Test', $cu->fresh()->status);

        $this->as($user)->get('/'.$result)
            ->assertOk()
            ->assertSee('Password Anda sudah kedaluwarsa.')
            ->assertSee('Ganti password untuk melanjutkan.')
            ->assertSee('Nilai ujian Anda sudah tersimpan.')
            ->assertSee(url('profile/password'), false)
            ->assertSee('Berikan Feedback Pelatihan');

        // Every button and page from there still leads to the password change.
        $this->as($user)->get('/mycourse/survey?id='.$cu->id)->assertRedirect('profile/password');
        $this->as($user)->get('/mycourse/start?id='.$cu->id)->assertRedirect('profile/password');
        $this->as($user)->get('/dashboard')->assertRedirect('profile/password');
        $this->as($user)->getJson('/'.$result)->assertForbidden();
    }

    public function test_only_the_result_of_that_exam_and_only_for_a_while()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);
        [$cu, $quiz] = $this->runningPostTest($user);
        [$other, $otherQuiz] = $this->runningPostTest($this->user('Peserta'));
        $mine = \App\Models\CourseUser::forceCreate(['course_id' => $otherQuiz->course_id, 'user_id' => $user->id, 'status' => 'Selesai Post Test', 'exam_result_post' => 'Lulus']);

        // No exam taken in this session: the result page is held like any page.
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)->assertRedirect('profile/password');

        $this->finishExam($user, $cu, $quiz);
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)->assertOk();
        $this->as($user)->get('/mycourse/exam_result?id='.$mine->id.'&quiz_id='.$otherQuiz->id)->assertRedirect('profile/password');

        Carbon::setTestNow(now()->addMinutes(31));
        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)->assertRedirect('profile/password');
    }

    public function test_the_reminder_names_a_reset_by_an_admin()
    {
        $user = $this->user('Peserta', ['must_change_password' => true]);
        [$cu, $quiz] = $this->runningPostTest($user);
        $this->finishExam($user, $cu, $quiz);

        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)
            ->assertOk()
            ->assertSee('Password Anda telah diatur oleh Admin.')
            ->assertDontSee('Password Anda sudah kedaluwarsa.');
    }

    public function test_no_reminder_when_the_password_is_valid()
    {
        $user = $this->user('Peserta');
        [$cu, $quiz] = $this->runningPostTest($user);
        $this->finishExam($user, $cu, $quiz);

        $this->as($user)->get('/mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id)
            ->assertOk()
            ->assertDontSee('Ganti password untuk melanjutkan.');
    }

    public function test_the_change_page_and_logout_stay_reachable()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2)]);

        $this->as($user)->get('/profile/password')->assertOk();
        $this->as($user)->post('/logout')->assertRedirect();
    }

    public function test_terms_consent_and_password_change_do_not_loop()
    {
        $this->setExpiryMonths(1);
        $user = $this->user('Peserta', [
            'password_changed_at' => now()->subMonths(2),
            'terms_version' => null,
            'terms_accepted_at' => null,
        ]);

        $this->as($user)->get('/dashboard')->assertRedirect('persetujuan-syarat-ketentuan');
        $this->as($user)->get('/persetujuan-syarat-ketentuan')->assertOk();
        $this->as($user)->get('/profile/password')->assertRedirect('persetujuan-syarat-ketentuan');
    }

    public function test_an_admin_logged_in_as_the_user_is_not_held()
    {
        $this->setExpiryMonths(1);
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta', ['password_changed_at' => now()->subMonths(2), 'must_change_password' => true]);

        $this->as($user, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)])
            ->get('/profile/index')
            ->assertOk();

        $this->as($user, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)])
            ->get('/profile/password')
            ->assertOk()
            ->assertDontSee('Password Anda sudah kedaluwarsa');
    }

    public function test_a_password_changed_by_an_admin_logged_in_as_the_user_stays_forced()
    {
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta');

        $this->as($user, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)])
            ->post('/profile/update_password', $this->changePasswordPayload())
            ->assertRedirect('profile/index');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    // ------------------------------------------------------- admin-set passwords

    public function test_a_password_reset_by_an_admin_must_be_changed_at_next_login()
    {
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta');

        $this->as($admin)->post('/management/user/update', [
            'id' => $user->id,
            'email' => $user->email,
            'name' => 'Nama Baru',
            'nik' => '3201234567890001',
            'phone_number' => $user->phone_number,
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            'role' => 'Peserta',
            'new_password' => 'Reset#12345',
        ])->assertRedirect('management/user/index');

        $user = $user->fresh();
        $this->assertTrue($user->must_change_password);
        $this->as($user)->get('/dashboard')->assertRedirect('profile/password');
        $this->as($user)->get('/profile/password')->assertOk()->assertSee('di-reset oleh Admin');
    }

    public function test_editing_a_user_without_a_new_password_does_not_force_a_change()
    {
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta');

        $this->as($admin)->post('/management/user/update', [
            'id' => $user->id,
            'email' => $user->email,
            'name' => 'Nama Baru',
            'nik' => '3201234567890001',
            'phone_number' => $user->phone_number,
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            'role' => 'Peserta',
        ])->assertRedirect('management/user/index');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_an_admin_created_user_must_change_the_password_at_first_login()
    {
        $admin = $this->user('Super Admin');

        $this->as($admin)->post('/management/user/store', [
            'email' => 'baru@contoh.id',
            'password' => 'Rahasia#1',
            'name' => 'Pengguna Baru',
            'nik' => '3201234567890009',
            'phone_number' => '081299990000',
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            'type' => 'Pelaku Usaha',
            'role' => 'Peserta',
        ])->assertRedirect('management/user/index');

        $created = User::where('email', 'baru@contoh.id')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertNotNull($created->password_changed_at);
    }

    public function test_changing_the_own_password_clears_the_flag_and_restarts_the_age()
    {
        $this->setExpiryMonths(1);
        Carbon::setTestNow('2026-11-26 09:00:00');
        $user = $this->user('Peserta', ['password_changed_at' => '2026-09-01 08:00:00', 'must_change_password' => true]);

        $this->as($user)->post('/profile/update_password', $this->changePasswordPayload())
            ->assertRedirect('profile/index');

        $user = $user->fresh();
        $this->assertFalse($user->must_change_password);
        $this->assertSame('2026-11-26 09:00:00', $user->password_changed_at->format('Y-m-d H:i:s'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->as($user)->get('/profile/index')->assertOk();
    }

    // ------------------------------------------------------------- reminder

    public function test_a_reminder_banner_shows_seven_days_before_expiry()
    {
        $this->setExpiryMonths(6);
        Carbon::setTestNow('2026-11-26 09:00:00');
        $soon = $this->user('Peserta', ['password_changed_at' => '2026-06-01 09:00:00']);
        $later = $this->user('Peserta', ['password_changed_at' => '2026-06-10 09:00:00']);

        $this->as($soon)->get('/profile/index')
            ->assertOk()
            ->assertSee('password Anda akan kedaluwarsa dalam 5 hari')
            ->assertSee('01 Desember 2026');
        $this->as($later)->get('/profile/index')->assertOk()->assertDontSee('akan kedaluwarsa');
    }

    // ---------------------------------------------------------- settings page

    public function test_admin_and_super_admin_can_open_the_settings_page()
    {
        foreach (['Admin', 'Super Admin'] as $role) {
            $this->as($this->user($role))->get('/setting/security/index')
                ->assertOk()
                ->assertSee('Pengaturan Keamanan Akun');
        }
    }

    public function test_a_participant_cannot_open_or_save_the_settings()
    {
        $user = $this->user('Peserta');

        $this->as($user)->get('/setting/security/index')->assertForbidden();
        $this->as($user)->post('/setting/security/update', ['password_expiry_months' => 3])->assertForbidden();
        $this->assertSame(0, (int) Apps::first()->password_expiry_months);
    }

    public function test_the_admin_menu_links_the_settings_page_but_hides_super_admin_items()
    {
        $this->as($this->user('Admin'))->get('/management/user/index')
            ->assertOk()
            ->assertSee(url('setting/security/index'), false)
            ->assertDontSee(url('setting/app/index'), false);
    }

    public function test_saving_the_setting_is_validated_and_logged()
    {
        $admin = $this->user('Admin');

        foreach ([-1, 25, 'abc', 1.5, ''] as $invalid) {
            $this->as($admin)->from('/setting/security/index')
                ->post('/setting/security/update', ['password_expiry_months' => $invalid])
                ->assertSessionHasErrors('password_expiry_months');
        }
        $this->assertSame(0, (int) Apps::first()->password_expiry_months);

        $this->as($admin)->post('/setting/security/update', ['password_expiry_months' => 6])
            ->assertRedirect('setting/security/index');
        $this->assertSame(6, (int) Apps::first()->password_expiry_months);
        $this->assertTrue(LogActivity::where('subject', 'Merubah masa berlaku password: nonaktif -> 6 bulan')->exists());

        $this->as($admin)->post('/setting/security/update', ['password_expiry_months' => 24])
            ->assertRedirect('setting/security/index');
        $this->assertSame(24, (int) Apps::first()->password_expiry_months);
    }

    public function test_saving_the_setting_requires_post()
    {
        $this->as($this->user('Super Admin'))->get('/setting/security/update')->assertStatus(405);
    }
}
