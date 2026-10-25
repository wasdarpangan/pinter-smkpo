<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use App\Services\Otp\SmtpProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeOtpSender;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Tests\Support\FakeSmtpProbe;
use Tests\TestCase;

/**
 * Registrasi WA -> Email -> Aktif, alur verify_email, pengingat
 * non-blocking, dan opsi "kirim ke email" pada lupa password.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config(['app.env' => 'local', 'services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
        Mail::fake();
    }

    private function mailAvailable(): void
    {
        $this->app->instance(SmtpProbe::class, new FakeSmtpProbe());

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.example.test',
            'mail.mailers.smtp.port' => 2525,
            'mail.mailers.smtp.username' => 'mailer-user',
            'mail.mailers.smtp.password' => 'mailer-secret',
            'mail.mailers.smtp.encryption' => 'tls',
            'mail.from.address' => 'no-reply@example.test',
            'mail.from.name' => 'PINTER SMKPO',
        ]);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => bcrypt('Rahasia#1'),
            'status' => 'Pengajuan',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            // Registrants start with an unverified email address.
            'email_verified_at' => null,
        ], $attributes));
    }

    private function payload(array $payload = []): array
    {
        return array_merge(['g-recaptcha-response' => 'stub'], $payload);
    }

    private function sentCode(): string
    {
        $mail = Mail::sent(OtpMail::class)->last();

        $this->assertNotNull($mail, 'no OTP email was sent');

        return (string) $mail->code;
    }

    // ---------------------------------------------------- registrasi WA -> Email

    public function test_registration_waits_for_the_email_code_before_activating()
    {
        $this->mailAvailable();

        $user = $this->user();
        $phoneCode = app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->payload(['otp' => $phoneCode]))
            ->assertRedirect('register/verify_email');

        $user = $user->fresh();
        $this->assertSame('Pengajuan', $user->status);
        $this->assertNotNull($user->phone_number_verified_at);
        $this->assertNull($user->email_verified_at);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => $this->sentCode()]))
            ->assertRedirect('dashboard');

        $user = $user->fresh();
        $this->assertSame('Aktif', $user->status);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_registration_skips_the_email_step_when_email_is_not_available()
    {
        // No SMTP probe/configuration: the email step is skipped on purpose.
        $user = $this->user();
        $phoneCode = app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->payload(['otp' => $phoneCode]))
            ->assertRedirect('dashboard');

        $user = $user->fresh();
        $this->assertSame('Aktif', $user->status);
        $this->assertNull($user->email_verified_at);
        Mail::assertNothingSent();
    }

    public function test_resending_the_email_code_is_blocked_during_the_cooldown()
    {
        $this->mailAvailable();

        $user = $this->user();
        $phoneCode = app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->payload(['otp' => $phoneCode]))
            ->assertRedirect('register/verify_email');

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/send_otp')
            ->assertRedirect('register/verify_email')
            ->assertSessionHas('failed');

        $this->assertSame(1, Mail::sent(OtpMail::class)->count());
    }

    public function test_wrong_email_code_keeps_the_account_pending()
    {
        $this->mailAvailable();

        // The participant already passed the WhatsApp step and is on the email step.
        $user = $this->user(['phone_number_verified_at' => now()]);
        app(OtpService::class)->issue($user, OtpService::PURPOSE_VERIFY_EMAIL);

        $this->withSession(['tmp_id' => $user->id])->get('/register/verify_email')->assertOk();

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => '000000']))
            ->assertSessionHas('failed', 'Kode OTP tidak sesuai!');

        $this->assertSame('Pengajuan', $user->fresh()->status);
    }

    // --------------------------------------------- verify_email untuk user login

    public function test_logged_in_user_can_verify_the_email_address()
    {
        $this->mailAvailable();

        $user = $this->user(['status' => 'Aktif', 'email_verified_at' => null]);

        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->get('/profile/verify_email')
            ->assertOk()
            ->assertSee($user->email);

        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->post('/profile/verify_email/send_otp')
            ->assertRedirect('profile/verify_email')
            ->assertSessionHas('success');

        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->post('/profile/verify_email/verify', ['otp' => $this->sentCode()])
            ->assertRedirect('profile/verify_email');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_reminder_is_shown_until_the_email_is_verified()
    {
        $this->mailAvailable();

        $user = $this->user(['status' => 'Aktif', 'email_verified_at' => null]);

        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->get('/profile/index')
            ->assertOk()
            ->assertSee('Verifikasi email Anda');

        $this->mailAvailable();
        $user->email_verified_at = now();
        $user->save();

        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->get('/profile/index')
            ->assertOk()
            ->assertDontSee('Verifikasi email Anda');
    }

    // ------------------------------------------- opsi kirim kode ke email

    public function test_send_otp_email_rechecks_the_conditions_on_the_server()
    {
        $this->mailAvailable();

        $unverified = $this->user(['status' => 'Aktif', 'email_verified_at' => null]);

        $this->withSession(['reset_phone' => $unverified->phone_number])
            ->post('/password/send_otp_email')
            ->assertRedirect('password/confirm_otp')
            ->assertSessionHas('success', 'Jika nomor terdaftar dan email sudah terverifikasi, kode OTP akan dikirim ke email.');

        Mail::assertNothingSent();
    }

    public function test_send_otp_email_delivers_the_code_for_a_verified_email()
    {
        $this->mailAvailable();

        $verified = $this->user(['status' => 'Aktif', 'email_verified_at' => now()]);

        $this->withSession(['reset_phone' => $verified->phone_number])
            ->post('/password/send_otp_email')
            ->assertRedirect('password/confirm_otp')
            ->assertSessionHas('success', 'Jika nomor terdaftar dan email sudah terverifikasi, kode OTP akan dikirim ke email.');

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($verified) {
            return $mail->hasTo($verified->email) && $mail->code !== null;
        });
    }

    // ------------------------------- langkah email wajib setelah verifikasi HP

    public function test_email_step_cannot_activate_an_account_without_phone_verification()
    {
        // Email not available: the skip path must never activate an account whose
        // phone number has not been verified.
        $user = $this->user();

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/send_otp')
            ->assertRedirect('register/confirm_otp');

        $user = $user->fresh();
        $this->assertSame('Pengajuan', $user->status);
        $this->assertNull($user->phone_number_verified_at);
    }

    public function test_email_step_does_not_issue_a_code_before_phone_verification()
    {
        $this->mailAvailable();

        $user = $this->user();

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/send_otp')
            ->assertRedirect('register/confirm_otp');

        Mail::assertNothingSent();
        $this->assertNull($user->fresh()->otp_hash);
        $this->assertSame('Pengajuan', $user->fresh()->status);
    }

    public function test_email_step_page_and_verification_need_a_verified_phone()
    {
        $this->mailAvailable();

        $user = $this->user();
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_VERIFY_EMAIL);

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/verify_email')
            ->assertRedirect('register/confirm_otp');

        // Even a correct email code must not activate the account before the
        // WhatsApp verification has happened.
        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => $code]))
            ->assertRedirect('register/confirm_otp');

        $this->assertSame('Pengajuan', $user->fresh()->status);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    // ------------------------------------- melanjutkan ke langkah yang belum selesai

    public function test_resume_after_the_phone_step_goes_to_the_email_step()
    {
        $user = $this->user(['phone_number_verified_at' => now()]);

        // Session resume: back on the registration form after the WhatsApp step.
        $this->withSession(['tmp_id' => $user->id])
            ->get('/register')
            ->assertRedirect('register/verify_email');

        // Login resume: the session expired while waiting on the email step.
        $this->post('/login', ['username' => $user->email, 'password' => 'Rahasia#1'])
            ->assertRedirect('register/verify_email');
    }

    public function test_resume_before_the_phone_step_stays_on_the_whatsapp_step()
    {
        $user = $this->user();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register')
            ->assertRedirect('register/confirm_otp');
    }

    public function test_changing_the_number_clears_the_phone_verification_stamp()
    {
        // A channel must exist for the number change; the delivery itself is stubbed.
        config(['services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);
        $sender = new FakeOtpSender();
        $this->app->instance(OtpSender::class, $sender);

        $user = $this->user(['phone_number_verified_at' => now()]);
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_number_whatsapp', $this->payload(['new_phone_number' => '081299988776']))
            ->assertRedirect('register/confirm_otp');

        $user = $user->fresh();
        $this->assertSame('081299988776', $user->phone_number);
        // The new number has not proven anything yet.
        $this->assertNull($user->phone_number_verified_at);
        $this->assertNotSame('', $code);
    }

    // ------------------------------- halaman reset tidak membedakan nomor

    public function test_reset_page_shows_the_email_option_the_same_for_every_number()
    {
        $this->mailAvailable();

        $registered = $this->user(['status' => 'Aktif', 'email_verified_at' => now()]);

        $page = $this->withSession(['reset_phone' => $registered->phone_number])
            ->get('/password/confirm_otp')
            ->assertOk();

        // The option appears whenever the email channel works - without any
        // address or account state that would reveal the number is registered.
        $page->assertSee('Kirim Kode ke Email');
        $page->assertDontSee($registered->email);
        $page->assertDontSee('***@');

        $unknown = $this->withSession(['reset_phone' => '089900002222'])
            ->get('/password/confirm_otp')
            ->assertOk();

        $unknown->assertSee('Kirim Kode ke Email');
        $unknown->assertDontSee('***@');
    }

    public function test_reset_page_is_identical_for_registered_and_unknown_numbers()
    {
        $this->mailAvailable();

        $verified = $this->user(['status' => 'Aktif', 'email_verified_at' => now()]);
        $unverified = $this->user(['status' => 'Aktif', 'email_verified_at' => null]);

        $render = function (string $phone) {
            $html = $this->withSession(['reset_phone' => $phone])
                ->get('/password/confirm_otp')
                ->assertOk()
                ->getContent();

            // Only the number the visitor typed and per-request tokens may differ.
            $html = str_replace($phone, '{phone}', $html);

            // reCAPTCHA renders a random widget id on every page load.
            $html = preg_replace('/buzzNoCaptchaId_[0-9a-f]+/', 'buzzNoCaptchaId_{id}', $html);

            return preg_replace('/name="_token" value="[^"]*"/', 'name="_token" value="{token}"', $html);
        };

        $pages = [
            $render($verified->phone_number),
            $render($unverified->phone_number),
            $render('089900002222'),
        ];

        $this->assertSame($pages[0], $pages[1]);
        $this->assertSame($pages[0], $pages[2]);
        $this->assertStringNotContainsString($verified->email, $pages[0]);
    }

    public function test_reset_page_hides_the_email_option_when_email_is_unavailable()
    {
        // Email channel not configured: no option at all (identical for everyone).
        $this->withSession(['reset_phone' => '089900002222'])
            ->get('/password/confirm_otp')
            ->assertOk()
            ->assertDontSee('Kirim Kode ke Email');
    }

    // ------------------------------------- ubah email di langkah registrasi

    /** A registrant who passed the WhatsApp step and sits on the email step. */
    private function onEmailStep(string $type): User
    {
        return $this->user([
            'type' => $type,
            'email' => 'salah.ketik@example.test',
            'phone_number_verified_at' => now(),
        ]);
    }

    public function test_pelaku_usaha_can_correct_the_email_and_verify_the_new_address()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/verify_email')
            ->assertOk()
            ->assertSee('Ubah Email');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/change_email')
            ->assertOk();

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => 'benar@example.test']))
            ->assertRedirect('register/verify_email');

        $user = $user->fresh();
        $this->assertSame('benar@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('Pengajuan', $user->status);

        $mail = Mail::sent(OtpMail::class)->last();
        $this->assertTrue($mail->hasTo('benar@example.test'));

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => $this->sentCode()]))
            ->assertRedirect('dashboard');

        $user = $user->fresh();
        $this->assertSame('Aktif', $user->status);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_a_code_sent_to_the_old_email_does_not_verify_the_new_one()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');

        $oldCode = app(OtpService::class)->issue($user, OtpService::PURPOSE_VERIFY_EMAIL);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => 'benar@example.test']))
            ->assertRedirect('register/verify_email');

        $newCode = $this->sentCode();
        $this->assertNotSame($oldCode, $newCode);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => $oldCode]));

        $this->assertSame('Pengajuan', $user->fresh()->status);
    }

    public function test_pengawas_cannot_change_the_email()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pengawas');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/verify_email')
            ->assertOk()
            ->assertDontSee('Ubah Email');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/change_email')
            ->assertNotFound();

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => 'lain@example.test']))
            ->assertNotFound();

        $this->assertSame('salah.ketik@example.test', $user->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_an_email_used_by_another_account_is_rejected()
    {
        $this->mailAvailable();
        $other = $this->user(['email' => 'dipakai@example.test', 'status' => 'Aktif']);
        $user = $this->onEmailStep('Pelaku Usaha');

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => $other->email]))
            ->assertSessionHasErrors('new_email');

        $this->assertSame('salah.ketik@example.test', $user->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_the_email_cannot_be_changed_before_the_phone_is_verified()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');
        $user->phone_number_verified_at = null;
        $user->save();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/change_email')
            ->assertRedirect('register/confirm_otp');

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => 'benar@example.test']))
            ->assertRedirect('register/confirm_otp');

        $this->assertSame('salah.ketik@example.test', $user->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_changing_the_email_respects_the_resend_cooldown()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/send_otp')
            ->assertRedirect('register/verify_email');

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', $this->payload(['new_email' => 'benar@example.test']))
            ->assertSessionHas('failed');

        $this->assertSame('salah.ketik@example.test', $user->fresh()->email);
        Mail::assertSent(OtpMail::class, 1);
    }

    public function test_change_email_without_a_registration_session_is_not_found()
    {
        $this->post('/register/change_email', $this->payload(['new_email' => 'benar@example.test']))
            ->assertNotFound();
    }

    // ---------------------- langkah WA tertutup setelah nomor terverifikasi

    public function test_whatsapp_step_redirects_to_the_email_step_once_the_phone_is_verified()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/confirm_otp')
            ->assertRedirect('register/verify_email');
    }

    public function test_resending_the_whatsapp_code_after_phone_verification_keeps_the_email_code()
    {
        $this->mailAvailable();
        $user = $this->onEmailStep('Pelaku Usaha');

        // A working WhatsApp/Telegram channel, so only the verified-phone guard can stop the resend.
        config(['services.telegram.bot_token' => 'bot-token', 'services.telegram.chat_id' => '-100123']);

        $emailCode = app(OtpService::class)->issue($user, OtpService::PURPOSE_VERIFY_EMAIL);
        $sender = new FakeOtpSender();
        $this->app->instance(OtpSender::class, $sender);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/resend_otp')
            ->assertRedirect('register/verify_email');

        // No WhatsApp code was issued, so the pending email code still works.
        $this->assertSame([], $sender->sent);
        $this->assertSame(OtpService::PURPOSE_VERIFY_EMAIL, $user->fresh()->otp_purpose);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verify_email/verify', $this->payload(['otp' => $emailCode]))
            ->assertRedirect('dashboard');

        $this->assertSame('Aktif', $user->fresh()->status);
    }

    public function test_whatsapp_step_stays_open_before_the_phone_is_verified()
    {
        $user = $this->user();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/confirm_otp')
            ->assertOk();
    }
}
