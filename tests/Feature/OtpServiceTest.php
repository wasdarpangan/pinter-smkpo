<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * OTP lifecycle.
 *
 * Only an HMAC of the code is stored, bound to user + purpose, with its own
 * expiry and attempt counter.
 */
class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The `captcha` rule performs an external Google call; the rules behind it
        // are what these tests exercise.
        Validator::extend('captcha', function () {
            return true;
        });
    }

    private function service(): OtpService
    {
        return app(OtpService::class);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'status' => 'Pengajuan',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes));
    }

    /** A 6 digit code that is guaranteed not to be $code. */
    private function otherCodeThan($code): string
    {
        return $code === '000000' ? '000001' : '000000';
    }

    public function test_issued_code_is_stored_as_a_hash_bound_to_user_and_purpose()
    {
        $user = $this->user(['otp' => '111111']); // legacy plaintext row
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $user->refresh();

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $user->otp_hash);
        $this->assertStringNotContainsString($code, $user->otp_hash);
        $this->assertSame(OtpService::PURPOSE_REGISTER_PHONE, $user->otp_purpose);
        $this->assertSame(0, (int) $user->otp_attempts);
        $this->assertTrue($user->otp_expires_at->greaterThan(now()->addSeconds(290)));
        $this->assertTrue($user->otp_expires_at->lessThanOrEqualTo(now()->addSeconds(300)));
        // The legacy plaintext column is neither written nor left populated.
        $this->assertNull($user->otp);
    }

    public function test_expiry_never_exceeds_the_ttl_when_issued_late_in_a_second()
    {
        $this->travelTo(now()->startOfSecond()->addMilliseconds(700));
        $user = $this->user();
        $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertTrue($user->fresh()->otp_expires_at->lessThanOrEqualTo(now()->addSeconds(300)));
        $this->assertTrue($user->fresh()->otp_expires_at->greaterThan(now()->addSeconds(299)));
    }

    public function test_correct_code_verifies_once()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNull($user->fresh()->otp_hash);
        $this->assertSame(OtpService::RESULT_MISSING, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    public function test_wrong_code_locks_the_code_after_max_attempts()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $wrong = $this->otherCodeThan($code);
        $maxAttempts = (int) config('otp.max_attempts');

        for ($attempt = 1; $attempt < $maxAttempts; $attempt++) {
            $this->assertSame(OtpService::RESULT_INVALID, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $wrong));
            $this->assertSame($attempt, (int) $user->fresh()->otp_attempts);
        }

        $this->assertSame(OtpService::RESULT_LOCKED, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $wrong));
        $this->assertNull($user->fresh()->otp_hash);

        // Even the correct code is worthless once the code has been destroyed.
        $this->assertSame(OtpService::RESULT_MISSING, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    public function test_code_expires_after_ttl()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->travel((int) config('otp.ttl') + 1)->seconds();

        $this->assertSame(OtpService::RESULT_EXPIRED, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_code_is_not_valid_for_another_purpose()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertSame(OtpService::RESULT_MISSING, $this->service()->verify($user, OtpService::PURPOSE_RESET_PASSWORD, $code));
        $this->assertNotNull($user->fresh()->otp_hash);

        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    public function test_code_is_not_valid_for_another_user()
    {
        $first = $this->user();
        $second = $this->user();

        $firstCode = $this->service()->issue($first, OtpService::PURPOSE_REGISTER_PHONE);
        do {
            $secondCode = $this->service()->issue($second, OtpService::PURPOSE_REGISTER_PHONE);
        } while ($secondCode === $firstCode);

        $this->assertSame(OtpService::RESULT_INVALID, $this->service()->verify($second, OtpService::PURPOSE_REGISTER_PHONE, $firstCode));
        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($second, OtpService::PURPOSE_REGISTER_PHONE, $secondCode));
    }

    public function test_new_code_replaces_the_previous_one()
    {
        $user = $this->user();

        $firstCode = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        do {
            $secondCode = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        } while ($secondCode === $firstCode);

        $this->assertSame(OtpService::RESULT_INVALID, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $firstCode));
        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $secondCode));
    }

    public function test_reset_password_only_accepts_a_code_issued_for_reset_password()
    {
        $user = $this->user(['status' => 'Aktif']);
        $registerCode = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $payload = [
            'otp' => $registerCode,
            'password' => 'Baru#1234',
            'password_confirmation' => 'Baru#1234',
            'g-recaptcha-response' => 'stub',
        ];

        // The number is taken from the session, seeded here like sendOTP does.
        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/update_otp', $payload)
            ->assertStatus(302);
        $this->assertFalse(Hash::check('Baru#1234', $user->fresh()->password));

        $payload['otp'] = $this->service()->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/update_otp', $payload)
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('Baru#1234', $user->fresh()->password));
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_issuing_a_code_without_a_hmac_key_fails_closed()
    {
        $user = $this->user();
        config(['otp.hmac_key' => '']);

        $this->expectException(\RuntimeException::class);

        $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
    }

    public function test_registration_verification_reports_a_wrong_code()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $response = $this->withSession(['tmp_id' => $user->id])->post('/register/verification', [
            'otp' => $this->otherCodeThan($code),
            'g-recaptcha-response' => 'stub',
        ]);

        $response->assertSessionHas('failed', 'Kode OTP tidak sesuai!');
        $this->assertSame('Pengajuan', $user->fresh()->status);
        $this->assertSame(1, (int) $user->fresh()->otp_attempts);
    }

    public function test_expired_registration_code_is_reported_as_expired()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->travel((int) config('otp.ttl') + 1)->seconds();

        $this->withSession(['tmp_id' => $user->id])->post('/register/verification', [
            'otp' => $code,
            'g-recaptcha-response' => 'stub',
        ])->assertSessionHas('failed', 'Kode OTP sudah kedaluwarsa, silakan kirim ulang kode baru.');

        $this->assertSame('Pengajuan', $user->fresh()->status);
    }

    // ------------------------------------------------ konsumsi atomik

    public function test_the_same_code_submitted_twice_concurrently_succeeds_only_once()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        // Two requests load the same row before either of them verifies.
        $first = $user->fresh();
        $second = $user->fresh();

        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($first, OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNotSame(OtpService::RESULT_OK, $this->service()->verify($second, OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_concurrent_wrong_codes_each_cost_one_attempt()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $wrong = $this->otherCodeThan($code);

        // Two requests load the same row before either of them counts its attempt.
        $first = $user->fresh();
        $second = $user->fresh();

        $this->assertSame(OtpService::RESULT_INVALID, $this->service()->verify($first, OtpService::PURPOSE_REGISTER_PHONE, $wrong));
        $this->assertSame(OtpService::RESULT_INVALID, $this->service()->verify($second, OtpService::PURPOSE_REGISTER_PHONE, $wrong));

        // No lost update: both guesses were counted.
        $this->assertSame(2, (int) $user->fresh()->otp_attempts);
    }

    public function test_concurrent_wrong_codes_cannot_exceed_the_attempt_limit()
    {
        $user = $this->user();
        $code = $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $wrong = $this->otherCodeThan($code);
        $maxAttempts = (int) config('otp.max_attempts');

        // Every request loaded the row while it still had zero attempts.
        $instances = [];
        for ($i = 0; $i < $maxAttempts; $i++) {
            $instances[] = $user->fresh();
        }

        foreach ($instances as $instance) {
            $this->service()->verify($instance, OtpService::PURPOSE_REGISTER_PHONE, $wrong);
        }

        // The limit was reached, so the code is gone even for a stale instance.
        $this->assertNull($user->fresh()->otp_hash);
        $this->assertNotSame(OtpService::RESULT_OK, $this->service()->verify($instances[0], OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    public function test_a_wrong_guess_against_an_old_code_does_not_touch_a_newer_code()
    {
        $user = $this->user();
        $this->service()->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $stale = $user->fresh();

        // A newer code is issued after the stale instance was loaded.
        $newCode = $this->service()->issue($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE);

        $this->service()->verify($stale, OtpService::PURPOSE_REGISTER_PHONE, $this->otherCodeThan($newCode));

        $this->assertSame(0, (int) $user->fresh()->otp_attempts);
        $this->assertSame(OtpService::RESULT_OK, $this->service()->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $newCode));
    }
}
