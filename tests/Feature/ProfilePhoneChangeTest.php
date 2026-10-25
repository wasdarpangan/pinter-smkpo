<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\Otp\OtpService;
use App\Services\Otp\SmtpProbe;
use Tests\Support\FakeSmtpProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The phone number of an active account only changes after re-entering the
 * current password and passing an OTP sent to the *new* number; the old number is
 * notified afterwards.
 */
class ProfilePhoneChangeTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia#1';

    protected function setUp(): void
    {
        parent::setUp();

        // No Telegram credentials, so no outbound HTTP call is made from the tests.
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
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes));
    }


    public function test_profile_update_cannot_change_the_phone_number_directly()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->withSession(['id' => $user->id])
            ->post('/profile/update', [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'nik' => $user->nik ?: '1111222233334444',
                'phone_number' => '089911112222',
                'address' => 'Jl. Baru No. 1',
                'company_name' => 'PT Baru',
                'position' => 'Staf',
            ])
            ->assertRedirect('profile/index')
            ->assertSessionHas('warning', function ($message) {
                return Str::contains($message, 'nomor HP tidak diubah');
            });

        $user = $user->fresh();
        $this->assertNotSame('089911112222', $user->phone_number);
        $this->assertSame('Nama Baru', $user->name);
    }

    public function test_change_phone_requires_the_current_password()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->withSession(['id' => $user->id])
            ->post('/profile/change_phone/send_otp', [
                'password' => 'Salah#123',
                'new_phone_number' => '089911112222',
            ])
            ->assertSessionHas('failed', 'Kata sandi tidak sesuai!');

        $this->assertNull(session('change_phone_pending'));
        $this->assertSame(0, (int) $user->fresh()->otp_attempts);
    }

    public function test_change_phone_send_is_refused_without_a_channel()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->withSession(['id' => $user->id])
            ->post('/profile/change_phone/send_otp', [
                'password' => self::PASSWORD,
                'new_phone_number' => '089911112222',
            ])
            ->assertSessionHas('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.');

        $this->assertNull(session('change_phone_pending'));
        $this->assertNotSame('089911112222', $user->fresh()->phone_number);
    }

    public function test_change_phone_verify_applies_the_new_number()
    {
        $user = $this->user(['status' => 'Aktif', 'phone_number_verified_at' => now()]);
        $code = $this->otp()->issue($user, OtpService::PURPOSE_CHANGE_PHONE);

        $this->withSession(['id' => $user->id, 'change_phone_pending' => '089911112222'])
            ->post('/profile/change_phone/verify', ['otp' => $code])
            ->assertRedirect('profile/index');

        $user = $user->fresh();
        $this->assertSame('089911112222', $user->phone_number);
        $this->assertNotNull($user->phone_number_verified_at);
        $this->assertNull($user->otp_hash);
        $this->assertNull(session('change_phone_pending'));
    }

    public function test_change_phone_verify_rejects_a_wrong_code()
    {
        $user = $this->user(['status' => 'Aktif']);
        $code = $this->otp()->issue($user, OtpService::PURPOSE_CHANGE_PHONE);

        $this->withSession(['id' => $user->id, 'change_phone_pending' => '089911112222'])
            ->post('/profile/change_phone/verify', ['otp' => $code === '000000' ? '000001' : '000000'])
            ->assertSessionHas('failed', 'Kode OTP tidak sesuai!');

        $this->assertNotSame('089911112222', $user->fresh()->phone_number);
    }

    public function test_change_phone_verify_requires_a_pending_request()
    {
        $user = $this->user(['status' => 'Aktif']);

        $this->withSession(['id' => $user->id])
            ->post('/profile/change_phone/verify', ['otp' => '123456'])
            ->assertSessionHas('failed', 'Tidak ada permintaan ubah nomor HP yang sedang berjalan. Silakan ulangi dari awal.');
    }

    private function mailConfigured(): void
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

    /** The change is also reported to the verified email address. */
    public function test_phone_change_is_also_notified_to_the_verified_email()
    {
        Mail::fake();
        $this->mailConfigured();

        $user = $this->user(['status' => 'Aktif', 'email_verified_at' => now()]);
        $code = $this->otp()->issue($user, OtpService::PURPOSE_CHANGE_PHONE);

        $this->withSession(['id' => $user->id, 'change_phone_pending' => '089911112222'])
            ->post('/profile/change_phone/verify', ['otp' => $code])
            ->assertRedirect('profile/index');

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email) && $mail->code === null;
        });
    }

    public function test_unverified_email_gets_no_notification()
    {
        Mail::fake();
        $this->mailConfigured();

        $user = $this->user(['status' => 'Aktif', 'email_verified_at' => null]);
        $code = $this->otp()->issue($user, OtpService::PURPOSE_CHANGE_PHONE);

        $this->withSession(['id' => $user->id, 'change_phone_pending' => '089911112222'])
            ->post('/profile/change_phone/verify', ['otp' => $code])
            ->assertRedirect('profile/index');

        Mail::assertNothingSent();
    }
}
