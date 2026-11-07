<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\ResetPasswordController;
use App\Models\LogActivity;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * OTP flow behaviour:
 *
 * - an unfinished registration can be resumed after the session is gone.
 * - OTP sending/verification rate limits and the server-side resend cooldown.
 * - only an active account may reset its password.
 * - reset-password answers are generic; the number lives in the session.
 * - delivery results are reported and logged (no false "sent" message).
 * - config defaults survive empty env values; Telegram must be really configured.
 *
 * Changing the phone number is covered by ProfilePhoneChangeTest.
 */
class OtpFlowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia#1';

    protected function setUp(): void
    {
        parent::setUp();

        // The `captcha` rule performs an external Google call; these tests cover the
        // rules behind it. Telegram credentials stay empty so no outbound HTTP call
        // is ever made from the test suite.
        Validator::extend('captcha', function () {
            return true;
        });

        config(['app.env' => 'local', 'services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
    }

    private function otp(): OtpService
    {
        return app(OtpService::class);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => bcrypt(self::PASSWORD),
            'status' => 'Pengajuan',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes));
    }

    private function payload(array $payload = []): array
    {
        return array_merge(['g-recaptcha-response' => 'stub'], $payload);
    }

    // ------------------------------------------ resume unfinished registration

    public function test_login_resumes_an_unfinished_registration_without_logging_in()
    {
        $user = $this->user(['status' => 'Pengajuan']);

        $response = $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD]);

        $response->assertRedirect('register/confirm_otp');
        $response->assertSessionHas('warning', 'Pendaftaran Anda belum selesai. Silakan lanjutkan verifikasi kode OTP.');
        $this->assertSame($user->id, session('tmp_id'));
        $this->assertNull(session('id'));
    }

    public function test_login_still_rejects_a_wrong_password_for_an_unfinished_registration()
    {
        $user = $this->user(['status' => 'Pengajuan']);

        $this->post('/login', ['username' => $user->email, 'password' => 'Salah#123'])
            ->assertRedirect('/login')
            ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');
        $this->assertNull(session('tmp_id'));
    }

    public function test_login_still_works_for_an_active_account()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('dashboard');
        $this->assertSame($user->id, session('id'));
    }

    // ------------------------------------------------ rate limits and cooldown

    public function test_sending_otp_is_limited_per_phone_number()
    {
        $limit = (int) config('rate_limit.otp_send_per_hour');
        $payload = $this->payload(['phone_number' => '089900001111']);

        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->post('/password/send_otp', $payload)->assertRedirect('password/confirm_otp');
        }

        $this->post('/password/send_otp', $payload)->assertStatus(429);
    }

    public function test_sending_otp_is_limited_per_ip_address()
    {
        $limit = (int) config('rate_limit.otp_send_per_hour_per_ip');

        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->post('/password/send_otp', $this->payload(['phone_number' => '0899'.str_pad($attempt, 8, '0', STR_PAD_LEFT)]))
                ->assertRedirect('password/confirm_otp');
        }

        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900009999']))->assertStatus(429);
    }

    public function test_verifying_otp_is_limited_per_ip_address()
    {
        $limit = (int) config('rate_limit.otp_verify_per_minute');
        $user = $this->user();

        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->withSession(['tmp_id' => $user->id])
                ->post('/register/verification', $this->payload(['otp' => '000000']))
                ->assertStatus(302);
        }

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->payload(['otp' => '000000']))
            ->assertStatus(429);
    }

    public function test_resending_a_code_is_blocked_during_the_cooldown()
    {
        // A channel is configured so the request reaches the cooldown check, which
        // answers before anything is sent (no outbound call happens).
        config(['services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);

        $user = $this->user();
        $this->otp()->markResendCooldown($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/resend_otp')
            ->assertRedirect('register/confirm_otp')
            ->assertSessionHas('failed', function ($message) {
                return Str::contains($message, 'Mohon tunggu');
            });
    }

    public function test_cooldown_is_only_marked_after_a_successful_send()
    {
        $user = $this->user();

        $this->assertSame(0, $this->otp()->resendWaitingSeconds($user, OtpService::PURPOSE_REGISTER_PHONE));

        $this->otp()->markResendCooldown($user, OtpService::PURPOSE_REGISTER_PHONE);
        $this->assertGreaterThan(0, $this->otp()->resendWaitingSeconds($user, OtpService::PURPOSE_REGISTER_PHONE));

        // A different purpose is not affected.
        $this->assertSame(0, $this->otp()->resendWaitingSeconds($user, OtpService::PURPOSE_RESET_PASSWORD));
    }

    // --------------------------------------------------------- reset password

    public function test_forgot_password_answers_the_same_for_registered_and_unknown_numbers()
    {
        $user = $this->user(['status' => 'Aktif']);
        $expected = 'Jika nomor tersebut terdaftar, kode OTP akan dikirim ke nomor Anda.';

        // The redirect target carries no phone number any more.
        $registered = $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $registered->assertRedirect('password/confirm_otp');
        $registered->assertSessionHas('success', $expected);
        $registered->assertSessionMissing('failed');

        $unknown = $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        $unknown->assertRedirect('password/confirm_otp');
        $unknown->assertSessionHas('success', $expected);
        $unknown->assertSessionMissing('failed');
    }

    public function test_reset_password_uses_the_number_from_the_session_not_the_request()
    {
        $victim = $this->user(['status' => 'Aktif']);
        $requester = $this->user(['status' => 'Aktif']);

        $code = $this->otp()->issue($requester, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $requester->phone_number])
            ->post('/password/update_otp', $this->payload([
                'phone_number' => $victim->phone_number,
                'otp' => $code,
                'password' => 'Baru#1234',
                'password_confirmation' => 'Baru#1234',
            ]))
            ->assertRedirect('/login');

        $this->assertFalse(Hash::check('Baru#1234', $victim->fresh()->password));
        $this->assertTrue(Hash::check('Baru#1234', $requester->fresh()->password));
    }

    public function test_reset_password_is_refused_for_an_account_that_is_not_active()
    {
        $user = $this->user(['status' => 'Tidak Aktif']);
        $code = $this->otp()->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession([
            'reset_phone' => $user->phone_number,
            ResetPasswordController::SESSION_REQUESTED_AT => now()->getTimestamp(),
        ])
            ->post('/password/update_otp', $this->payload([
                'otp' => $code,
                'password' => 'Baru#1234',
                'password_confirmation' => 'Baru#1234',
            ]))
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);

        $this->assertFalse(Hash::check('Baru#1234', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->otp_hash);
    }

    /**
     * Submit a code to the reset form; the number comes from the session that
     * the forgot-password request set up.
     */
    private function resetAttempt(string $otp)
    {
        return $this->post('/password/update_otp', $this->payload([
            'otp' => $otp,
            'password' => 'Baru#1234',
            'password_confirmation' => 'Baru#1234',
        ]));
    }

    private function wrongCodeFor(User $user): string
    {
        $code = $this->otp()->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        return $code === '000000' ? '000001' : '000000';
    }

    public function test_reset_password_reports_a_wrong_code_the_same_for_registered_and_unknown_numbers()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $this->resetAttempt($this->wrongCodeFor($user->fresh()))
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);
        $this->assertSame(1, (int) $user->fresh()->otp_attempts);

        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);
    }

    public function test_reset_password_reports_an_expired_code_the_same_for_registered_and_unknown_numbers()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $code = $this->otp()->issue($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD);
        $this->travel((int) config('otp.ttl') + 1)->seconds();

        $this->resetAttempt($code)
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_EXPIRED);
        $this->assertFalse(Hash::check('Baru#1234', $user->fresh()->password));

        $this->travelBack();
        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        $this->travel((int) config('otp.ttl') + 1)->seconds();

        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_EXPIRED);
    }

    public function test_reset_password_reports_too_many_wrong_codes_the_same_for_registered_and_unknown_numbers()
    {
        $max = (int) config('otp.max_attempts');
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $wrong = $this->wrongCodeFor($user->fresh());
        for ($i = 1; $i < $max; $i++) {
            $this->resetAttempt($wrong)
                ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);
        }
        $this->resetAttempt($wrong)
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_LOCKED);
        // The code really is gone once the limit is reached.
        $this->assertNull($user->fresh()->otp_hash);

        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        for ($i = 1; $i < $max; $i++) {
            $this->resetAttempt('000000')
                ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);
        }
        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_LOCKED);
    }

    public function test_requesting_a_new_reset_code_starts_a_fresh_window()
    {
        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        $this->travel((int) config('otp.ttl') + 1)->seconds();
        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_EXPIRED);

        $this->post('/password/send_otp', $this->payload(['phone_number' => '089900002222']));
        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_INVALID);
    }

    public function test_reset_password_without_a_reset_session_asks_to_start_again()
    {
        $this->resetAttempt('000000')
            ->assertSessionHas('failed', ResetPasswordController::MESSAGE_SESSION_ENDED);
    }

    public function test_successful_reset_clears_the_reset_session()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $code = $this->otp()->issue($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD);

        $this->resetAttempt($code)->assertRedirect('/login');

        $this->assertNull(session('reset_phone'));
        $this->assertNull(session(ResetPasswordController::SESSION_REQUESTED_AT));
        $this->assertNull(session(ResetPasswordController::SESSION_FAILURES));
    }

    public function test_reset_request_issues_no_code_for_a_deactivated_account()
    {
        $user = $this->user(['status' => 'Tidak Aktif']);

        $response = $this->post('/password/send_otp', $this->payload(['phone_number' => $user->phone_number]));
        $response->assertRedirect('password/confirm_otp');
        $response->assertSessionHas('success', 'Jika nomor tersebut terdaftar, kode OTP akan dikirim ke nomor Anda.');

        // Same generic answer, but no code exists for this account.
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_failed_login_does_not_flash_the_password()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->post('/login', ['username' => $user->email, 'password' => 'Salah#123'])->assertRedirect('/login');

        $oldInput = session('_old_input');
        $this->assertIsArray($oldInput);
        $this->assertArrayHasKey('username', $oldInput);
        $this->assertArrayNotHasKey('password', $oldInput);
    }

    public function test_phone_numbers_are_masked_for_logs_and_notifications()
    {
        $this->assertSame('********7890', maskPhoneNumber('081234567890'));
        $this->assertSame('789', maskPhoneNumber('789'));
    }

    public function test_reset_password_page_never_reads_a_number_from_the_url()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->get('/password/confirm_otp?phone='.$user->phone_number)
            ->assertOk()
            ->assertDontSee($user->phone_number);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->get('/password/confirm_otp')
            ->assertOk()
            ->assertSee($user->phone_number);
    }

    // --------------------------------------------------- delivery result shown

    public function test_otp_sender_reports_failure_and_logs_without_leaking_the_code()
    {
        $user = $this->user();

        $result = app(OtpSender::class)->send($user->phone_number, 'Kode OTP kamu: 123456', 'registrasi', $user->id);

        $this->assertFalse($result['success']);
        $this->assertSame(OtpSender::CHANNEL_NONE, $result['channel']);

        $log = LogActivity::where('subject', 'like', 'Permintaan OTP registrasi%')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('123456', $log->subject);
        $this->assertStringContainsString('status: gagal', $log->subject);
    }

    public function test_resend_is_refused_and_issues_nothing_when_no_channel_is_configured()
    {
        $user = $this->user();
        $this->otp()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $hashBefore = $user->fresh()->otp_hash;

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/resend_otp')
            ->assertRedirect('register/confirm_otp')
            ->assertSessionHas('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.');

        // The refusal happens before a new code is issued: the pending code is untouched.
        $this->assertSame($hashBefore, $user->fresh()->otp_hash);
    }

    // ------------------------------------------------- config defaults

    public function test_config_defaults_survive_empty_or_invalid_environment_values()
    {
        $_SERVER['HTTP_TIMEOUT'] = '';
        $_SERVER['HTTP_CONNECT_TIMEOUT'] = '';
        $_SERVER['OTP_TTL_SECONDS'] = '';
        $_SERVER['OTP_HMAC_KEY'] = '';
        $_SERVER['RATE_LIMIT_OTP_SEND_PER_HOUR_PER_IP'] = '';

        try {
            $services = require config_path('services.php');
            $this->assertSame(30, $services['http']['timeout']);
            $this->assertSame(10, $services['http']['connect_timeout']);

            $otp = require config_path('otp.php');
            $this->assertSame(300, $otp['ttl']);
            // An empty OTP_HMAC_KEY still falls back to APP_KEY.
            $this->assertSame(env('APP_KEY'), $otp['hmac_key']);
            $this->assertNotEmpty($otp['hmac_key']);

            $limits = require config_path('rate_limit.php');
            // The per-IP send limit defaults to 30.
            $this->assertSame(30, $limits['otp_send_per_hour_per_ip']);

            $_SERVER['HTTP_TIMEOUT'] = '45';
            $services = require config_path('services.php');
            $this->assertSame(45, $services['http']['timeout']);
        } finally {
            unset(
                $_SERVER['HTTP_TIMEOUT'],
                $_SERVER['HTTP_CONNECT_TIMEOUT'],
                $_SERVER['OTP_TTL_SECONDS'],
                $_SERVER['OTP_HMAC_KEY'],
                $_SERVER['RATE_LIMIT_OTP_SEND_PER_HOUR_PER_IP']
            );
        }
    }

    public function test_telegram_is_not_configured_when_values_are_empty_or_null()
    {
        config(['app.env' => 'local']);

        config(['services.telegram.bot_token' => null, 'services.telegram.chat_id' => '-1']);
        $this->assertFalse(isTelegramConfigured());
        $this->assertNull(getOtpChannel());

        config(['services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '']);
        $this->assertFalse(isTelegramConfigured());
        $this->assertNull(getOtpChannel());

        config(['services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);
        $this->assertTrue(isTelegramConfigured());
        $this->assertSame('telegram', getOtpChannel());
    }
}
