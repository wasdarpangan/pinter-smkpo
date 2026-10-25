<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\LogActivity;
use App\Models\User;
use App\Services\Otp\EmailChannel;
use App\Services\Otp\OtpMessage;
use App\Services\Otp\OtpService;
use App\Services\Otp\SmtpProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Tests\Support\FakeSmtpProbe;
use Tests\TestCase;

/**
 * Email channel.
 *
 * Availability = all eight MAIL_* values set AND the SMTP server answering
 * (cached for 5 minutes); when unavailable, email must not be offered or sent.
 */
class EmailChannelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config(['app.env' => 'local', 'services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);

        // No real SMTP connection is opened from the test suite.
        $this->app->instance(SmtpProbe::class, new FakeSmtpProbe());
    }

    private function mailConfigured(): void
    {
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
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes));
    }

    public function test_email_is_unavailable_until_all_mail_settings_are_set()
    {
        $channel = app(EmailChannel::class);

        $this->assertFalse($channel->isAvailable());

        $this->mailConfigured();
        Cache::flush();
        $this->assertTrue($channel->isAvailable());

        config(['mail.mailers.smtp.password' => '']);
        Cache::flush();
        $this->assertFalse($channel->isAvailable());
    }

    public function test_non_smtp_mailers_are_never_available_even_when_configured()
    {
        // Log/array write the rendered message (including the OTP code) into
        // the application log, so they must not count as an email channel.
        $this->mailConfigured();
        config(['mail.default' => 'log']);

        $channel = app(EmailChannel::class);
        $this->assertFalse($channel->isAvailable());

        Mail::fake();
        $result = $channel->sendCode($this->user(), OtpService::PURPOSE_RESET_PASSWORD, '123456', 'reset password');

        $this->assertFalse($result['success']);
        Mail::assertNothingSent();
    }

    public function test_unreachable_smtp_server_makes_the_channel_unavailable()
    {
        $this->mailConfigured();
        config(['mail.default' => 'smtp']);

        $probe = new FakeSmtpProbe();
        $probe->available = false;
        $this->app->instance(SmtpProbe::class, $probe);

        $this->assertFalse(app(EmailChannel::class)->isAvailable());
    }

    public function test_availability_is_cached_for_five_minutes()
    {
        $this->mailConfigured();

        $channel = app(EmailChannel::class);
        $this->assertTrue($channel->isAvailable());
        $this->assertTrue(Cache::has('otp:email:available'));

        // Config changes are not re-checked while the cache entry lives.
        config(['mail.mailers.smtp.password' => '']);
        $this->assertTrue($channel->isAvailable());
    }

    public function test_code_email_carries_the_code_in_the_body_but_never_in_the_subject()
    {
        $this->mailConfigured();
        Mail::fake();

        $user = $this->user();
        $result = app(EmailChannel::class)->sendCode($user, OtpService::PURPOSE_RESET_PASSWORD, '123456', 'reset password');

        $this->assertTrue($result['success']);
        $this->assertSame('email', $result['channel']);

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->code === '123456'
                && !str_contains($mail->subject, '123456')
                && str_contains($mail->subject, config('app.name'));
        });
    }

    public function test_code_email_layout_has_no_script_or_images_and_is_one_column()
    {
        $this->mailConfigured();

        // Rendered through the real mailer (no sending happens on render).
        $html = (new OtpMail(
            OtpMessage::codeSubject(OtpService::PURPOSE_RESET_PASSWORD),
            'Berikut kode verifikasi.',
            '123456',
            'reset password'
        ))->render();

        $this->assertStringContainsString('123456', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('max-width:600px', $html);
        $this->assertStringContainsString('lang="id"', $html);
    }

    public function test_send_is_refused_and_logged_when_email_is_not_available()
    {
        Mail::fake();

        $user = $this->user();
        $result = app(EmailChannel::class)->sendCode($user, OtpService::PURPOSE_RESET_PASSWORD, '123456', 'reset password');

        $this->assertFalse($result['success']);
        Mail::assertNothingSent();

        $log = LogActivity::where('subject', 'like', 'Permintaan OTP reset password | channel: email%')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('123456', $log->subject);
    }

    public function test_notification_email_is_sent_without_a_code()
    {
        $this->mailConfigured();
        Mail::fake();

        $user = $this->user();
        $result = app(EmailChannel::class)->sendNotice($user, 'phone_changed', [':phone' => '********7890'], 'ganti nomor');

        $this->assertTrue($result['success']);

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->code === null
                && str_contains($mail->intro, '********7890');
        });
    }
}
