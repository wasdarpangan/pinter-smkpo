<?php

namespace Tests\Feature;

use App\Jobs\SendOtpMessage;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Delivery of the reset password OTP and of plain notifications may run in
 * a queue, but the business process must not change and the queued payload must
 * never contain a plaintext OTP code.
 */
class SendOtpMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config(['app.env' => 'local', 'services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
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

    /** The delivery payload, decrypted only inside the job (and here, in tests). */
    private function payloadOf(SendOtpMessage $job): array
    {
        $property = new \ReflectionProperty(SendOtpMessage::class, 'encryptedPayload');
        $property->setAccessible(true);

        return (array) json_decode(Crypt::decryptString($property->getValue($job)), true);
    }

    public function test_queued_payload_never_contains_a_plaintext_code()
    {
        $job = SendOtpMessage::withCode('081234567890', OtpService::PURPOSE_RESET_PASSWORD, '654321', 'reset password', null);

        $serialized = serialize($job);

        $this->assertStringNotContainsString('654321', $serialized);
        $this->assertStringNotContainsString('081234567890', $serialized);
    }

    public function test_notice_payload_never_contains_the_replacement_values_in_clear()
    {
        $job = SendOtpMessage::withNotice('081234567890', 'phone_changed', [':phone' => '********7890'], 'ganti nomor', null);

        $this->assertStringNotContainsString('081234567890', serialize($job));
    }

    public function test_reset_password_send_is_dispatched_to_the_queue()
    {
        Bus::fake();

        $user = $this->user();
        app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/send_otp', [
                'phone_number' => $user->phone_number,
                'g-recaptcha-response' => 'stub',
            ])
            ->assertRedirect('password/confirm_otp');

        Bus::assertDispatched(SendOtpMessage::class);
    }

    public function test_inline_queue_run_keeps_the_old_follow_up_behaviour()
    {
        // QUEUE_CONNECTION=sync: the job runs inside the request. No channel is
        // configured, so the send fails and the code must be dropped - exactly
        // what the inline send did before the queue existed.
        $user = $this->user();
        app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/send_otp', [
                'phone_number' => $user->phone_number,
                'g-recaptcha-response' => 'stub',
            ])
            ->assertRedirect('password/confirm_otp');

        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_phone_change_notices_are_dispatched_to_the_queue()
    {
        Bus::fake();

        $user = $this->user(['email_verified_at' => now()]);
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_CHANGE_PHONE);

        $this->withSession(['id' => $user->id, 'change_phone_pending' => '089911112222'])
            ->post('/profile/change_phone/verify', ['otp' => $code])
            ->assertRedirect('profile/index');

        Bus::assertDispatched(SendOtpMessage::class, function (SendOtpMessage $job) {
            $payload = $this->payloadOf($job);

            return ($payload['kind'] ?? '') === 'notice';
        });

        // The email notice is queued as well.
        Bus::assertDispatched(SendOtpMessage::class, function (SendOtpMessage $job) {
            $payload = $this->payloadOf($job);

            return ($payload['transport'] ?? '') === 'email';
        });
    }

    public function test_cooldown_is_set_at_dispatch_even_when_the_send_fails()
    {
        // The cooldown moves to dispatch time so a long queue cannot be
        // used to request codes repeatedly.
        $user = $this->user();
        app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/send_otp', [
                'phone_number' => $user->phone_number,
                'g-recaptcha-response' => 'stub',
            ])
            ->assertRedirect('password/confirm_otp');

        $this->assertGreaterThan(0, app(OtpService::class)->resendWaitingSeconds($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD));
    }

    public function test_a_late_job_does_not_destroy_a_newer_code()
    {
        // A job that fails late may only drop the code it carried.
        $service = app(OtpService::class);
        $user = $this->user();

        $oldCode = $service->issue($user, OtpService::PURPOSE_RESET_PASSWORD);
        do {
            $newCode = $service->issue($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD);
        } while ($newCode === $oldCode);

        $this->assertFalse($service->invalidateIssuedCode($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD, $oldCode));
        $this->assertNotNull($user->fresh()->otp_hash);

        $this->assertTrue($service->invalidateIssuedCode($user->fresh(), OtpService::PURPOSE_RESET_PASSWORD, $newCode));
        $this->assertNull($user->fresh()->otp_hash);
    }
}
