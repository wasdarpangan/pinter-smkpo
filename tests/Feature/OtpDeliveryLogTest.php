<?php

namespace Tests\Feature;

use App\Models\LogActivity;
use App\Models\User;
use App\Services\Otp\DeliveryErrorKind;
use App\Services\Otp\EmailChannel;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use App\Services\Otp\SmtpProbe;
use App\Services\Settings\AppCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Support\FakeSmtpProbe;
use Tests\TestCase;

/**
 * A failed OTP delivery that ends in an exception is logged (activity log) and
 * returned with an error category only: mailer and HTTP exception messages carry
 * the SMTP host/port or the gateway URL, and Admin can read the activity log.
 */
class OtpDeliveryLogTest extends TestCase
{
    use RefreshDatabase;

    private const SMTP_HOST = 'smtp.rahasia.example';
    private const SMTP_ERROR = 'Connection could not be established with host "ssl://smtp.rahasia.example:465": stream_socket_client(): Unable to connect to ssl://smtp.rahasia.example:465 (Connection refused)';
    private const GATEWAY_ERROR = 'cURL error 28: Operation timed out after 10001 milliseconds for https://gateway.rahasia.example:8443/bot123456:ABC-token-rahasia/sendMessage';
    private const SECRETS = ['smtp.rahasia.example', ':465', 'ssl://', 'gateway.rahasia.example', ':8443', 'token-rahasia', 'stream_socket_client', 'cURL error'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
        $this->app->instance(SmtpProbe::class, new FakeSmtpProbe());
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => self::SMTP_HOST,
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.username' => 'mailer-user',
            'mail.mailers.smtp.password' => 'mailer-secret',
            'mail.mailers.smtp.encryption' => 'ssl',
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
            'email_verified_at' => null,
        ], $attributes));
    }

    private function failingMailer(): void
    {
        Mail::shouldReceive('to')->andThrow(new TransportException(self::SMTP_ERROR));
    }

    private function assertNoSecretIn(string $text): void
    {
        foreach (self::SECRETS as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    private function logs(): string
    {
        return LogActivity::pluck('subject')->implode("\n");
    }

    public function test_an_smtp_exception_is_logged_as_a_category_without_host_or_port()
    {
        $this->failingMailer();
        $user = $this->user();

        $result = app(EmailChannel::class)->sendCode($user, OtpService::PURPOSE_VERIFY_EMAIL, '123456', 'verifikasi email');

        $this->assertFalse($result['success']);
        $this->assertSame('email', $result['channel']);
        $this->assertSame('error: refused', $result['message']);

        $logs = $this->logs();
        $this->assertStringContainsString('Permintaan OTP verifikasi email | channel: email', $logs);
        $this->assertStringContainsString('status: gagal | info: error: refused', $logs);
        $this->assertNoSecretIn($logs);
        $this->assertStringNotContainsString('123456', $logs);
    }

    public function test_a_gateway_exception_is_logged_as_a_category_without_url_or_token()
    {
        // The WatZap payload is built inside the send; a failure there stands in
        // for any exception thrown while talking to the gateway.
        $this->mock(AppCredentials::class, function ($mock) {
            $mock->shouldReceive('watzap')->andThrow(new \RuntimeException(self::GATEWAY_ERROR));
        });
        $user = $this->user();

        $result = app(OtpSender::class)->send($user->phone_number, 'Kode OTP kamu: 123456', 'registrasi', $user->id, 'whatsapp');

        $this->assertFalse($result['success']);
        $this->assertSame('whatsapp', $result['channel']);
        $this->assertSame('error: timeout', $result['message']);

        $logs = $this->logs();
        $this->assertStringContainsString('Permintaan OTP registrasi | channel: whatsapp', $logs);
        $this->assertStringContainsString('status: gagal | info: error: timeout', $logs);
        $this->assertNoSecretIn($logs);
        $this->assertNoSecretIn(json_encode($result));
        $this->assertStringNotContainsString('123456', $logs);
    }

    public function test_application_messages_that_are_not_exceptions_are_still_logged()
    {
        $user = $this->user();

        app(OtpSender::class)->send($user->phone_number, 'Kode OTP kamu: 123456', 'registrasi', $user->id);

        $this->assertStringContainsString('info: Channel pengiriman OTP belum dikonfigurasi', $this->logs());
    }

    public function test_the_browser_never_receives_the_exception_message()
    {
        $this->failingMailer();
        $user = $this->user();

        $response = $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->post('/profile/verify_email/send_otp')
            ->assertRedirect('profile/verify_email')
            ->assertSessionHas('failed');

        $this->assertNoSecretIn($response->getContent());
        $this->assertNoSecretIn((string) session('failed'));
        $this->assertNoSecretIn($this->logs());
        $this->assertStringContainsString('info: error: refused', $this->logs());
    }

    public function test_error_categories()
    {
        $cases = [
            'timeout' => 'Connection to "smtp.example:587" timed out.',
            'dns' => 'php_network_getaddresses: getaddrinfo for smtp.example failed',
            'refused' => 'Connection refused',
            'tls' => 'stream_socket_enable_crypto(): SSL operation failed with code 1',
            'auth' => 'Failed to authenticate on SMTP server with username "x" using the following authenticators',
            'other' => 'Something unexpected',
        ];
        foreach ($cases as $kind => $message) {
            $this->assertSame($kind, DeliveryErrorKind::of(new \RuntimeException($message)), $message);
        }
        $this->assertSame('auth', DeliveryErrorKind::of(new \RuntimeException('Expected response code "235" but got code "535", with message "535 5.7.8 Username and Password not accepted"')));
    }
}
