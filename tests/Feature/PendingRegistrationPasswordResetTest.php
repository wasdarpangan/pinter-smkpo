<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\ResetPasswordController;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\Support\FakeOtpSender;
use Tests\TestCase;

/**
 * A participant whose registration is unfinished (Pengajuan) and who forgot the
 * password can reset it with a code sent to the registered WhatsApp number.
 * The reset does not log them in: the registration continues where it stopped.
 */
class PendingRegistrationPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /** @var FakeOtpSender */
    private $sender;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', fn () => true);
        config(['app.env' => 'local', 'services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);

        $this->sender = new FakeOtpSender();
        $this->app->instance(OtpSender::class, $this->sender);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => bcrypt('Lama#1234'),
            'status' => 'Pengajuan',
            'role' => 'Peserta',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function resetWithCode(User $user, string $code)
    {
        return $this->withSession([
            'reset_phone' => $user->phone_number,
            ResetPasswordController::SESSION_REQUESTED_AT => now()->getTimestamp(),
        ])->post('/password/update_otp', [
            'g-recaptcha-response' => 'stub',
            'otp' => $code,
            'password' => 'Baru#1234',
            'password_confirmation' => 'Baru#1234',
        ]);
    }

    public function test_a_reset_code_is_sent_for_an_unfinished_registration()
    {
        $user = $this->user();

        $this->post('/password/send_otp', ['g-recaptcha-response' => 'stub', 'phone_number' => $user->phone_number])
            ->assertRedirect('password/confirm_otp')
            ->assertSessionHas('success', 'Jika nomor tersebut terdaftar, kode OTP akan dikirim ke nomor Anda.');

        $this->assertSame(OtpService::PURPOSE_RESET_PASSWORD, $user->fresh()->otp_purpose);
        $this->assertCount(1, $this->sender->sent);
        $this->assertSame($user->phone_number, $this->sender->sent[0]['phone']);
    }

    public function test_reset_continues_the_registration_without_logging_in()
    {
        $user = $this->user();
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->resetWithCode($user, $code)
            ->assertRedirect('register/confirm_otp')
            ->assertSessionHas('success', 'Password Anda berhasil direset. Pendaftaran Anda belum selesai, silakan lanjutkan verifikasi.');

        $user = $user->fresh();
        $this->assertTrue(Hash::check('Baru#1234', $user->password));
        $this->assertSame('Pengajuan', $user->status);
        $this->assertNull($user->phone_number_verified_at);
        $this->assertFalse(session()->has('id'));
        $this->assertSame($user->id, session('tmp_id'));
    }

    public function test_reset_goes_to_the_email_step_when_the_number_is_already_verified()
    {
        $user = $this->user(['phone_number_verified_at' => now()]);
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->resetWithCode($user, $code)->assertRedirect('register/verify_email');

        $this->assertSame('Pengajuan', $user->fresh()->status);
        $this->assertFalse(session()->has('id'));
    }

    public function test_the_new_password_resumes_the_registration_at_login()
    {
        $user = $this->user();
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);
        $this->resetWithCode($user, $code);

        $this->flushSession();
        $this->post('/login', ['username' => $user->email, 'password' => 'Baru#1234'])
            ->assertRedirect('register/confirm_otp');

        $this->assertFalse(session()->has('id'));
        $this->assertSame($user->id, session('tmp_id'));
    }

    public function test_an_active_account_still_logs_in_from_the_start_page_after_reset()
    {
        $user = $this->user(['status' => 'Aktif']);
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->resetWithCode($user, $code)
            ->assertRedirect('/login')
            ->assertSessionHas('success', 'Password Anda berhasil direset, silahkan Login dengan password yang baru.');

        $this->assertFalse(session()->has('tmp_id'));
    }

    public function test_a_wrong_code_changes_nothing()
    {
        $user = $this->user();
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);
        $wrong = $code === '000000' ? '000001' : '000000';

        $this->resetWithCode($user, $wrong)->assertSessionHas('failed');

        $this->assertTrue(Hash::check('Lama#1234', $user->fresh()->password));
        $this->assertFalse(session()->has('tmp_id'));
    }
}
