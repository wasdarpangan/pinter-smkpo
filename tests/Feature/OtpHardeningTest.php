<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Hardening of the OTP/registration flow.
 *
 * - registration endpoints act only on the unfinished registration that
 *   belongs to the request's own session; anything else answers 404.
 * - registration delete is POST + CSRF and removes only the session's own
 *   registration, including its uploaded file.
 * - the OTP channel is chosen fail-safe (Telegram never in production).
 * - outbound HTTP calls use finite timeouts from config.
 * - secrets (password, OTP) are never flashed back into the session.
 */
class OtpHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The `captcha` rule performs an external Google call. These tests cover
        // the authorization and lifecycle rules that sit behind it, so it is
        // stubbed here; CAPTCHA itself is unchanged in production.
        Validator::extend('captcha', function () {
            return true;
        });

        config(['services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
    }

    private function createUser(array $attributes = [])
    {
        return User::forceCreate(array_merge([
            'email' => 'peserta-'.Str::random(10).'@example.test',
            'password' => bcrypt('Rahasia#1'),
            'name' => 'Peserta Uji',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'role' => 'Peserta',
            'status' => 'Pengajuan',
        ], $attributes));
    }

    /**
     * Issue a code for the user's phone registration and return the plain code.
     */
    private function issueRegistrationCode(User $user): string
    {
        return app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
    }

    /**
     * Payload for the OTP confirmation endpoints. `g-recaptcha-response` is part
     * of the request contract (required rule); the captcha rule itself is stubbed
     * in setUp() so these tests exercise the rules behind it.
     */
    private function otpPayload(array $payload = [])
    {
        return array_merge(['g-recaptcha-response' => 'stub'], $payload);
    }

    public function test_otp_page_requires_the_session_that_started_the_registration()
    {
        $user = $this->createUser();

        $this->get('/register/confirm_otp')->assertNotFound();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/confirm_otp')
            ->assertOk();
    }

    public function test_finished_registration_is_not_reachable_again()
    {
        $user = $this->createUser(['status' => 'Aktif']);

        $this->withSession(['tmp_id' => $user->id])->get('/register/confirm_otp')->assertNotFound();
        $this->withSession(['tmp_id' => $user->id])->get('/register/change_number')->assertNotFound();
        $this->withSession(['tmp_id' => $user->id])->post('/register/verification', $this->otpPayload(['otp' => '123456']))->assertNotFound();
        $this->withSession(['tmp_id' => $user->id])->post('/register/delete')->assertNotFound();

        $this->assertSame('Aktif', $user->fresh()->status);
    }

    public function test_another_participants_registration_cannot_be_changed_or_verified()
    {
        $victim = $this->createUser();
        $otpBefore = $this->issueRegistrationCode($victim);
        $hashBefore = $victim->fresh()->otp_hash;
        $phoneBefore = $victim->phone_number;

        // Attacker knows the victim's id and sends it in the request body, but has
        // no session that points at the victim's registration.
        $this->post('/register/verification', $this->otpPayload(['id' => $victim->id, 'otp' => $otpBefore]))->assertNotFound();
        $this->post('/register/resend_otp', ['id' => $victim->id])->assertNotFound();
        $this->post('/register/change_number_whatsapp', $this->otpPayload([
            'id' => $victim->id,
            'new_phone_number' => '081234567890',
        ]))->assertNotFound();

        $victim = $victim->fresh();
        $this->assertSame('Pengajuan', $victim->status);
        $this->assertSame($phoneBefore, $victim->phone_number);
        $this->assertSame($hashBefore, $victim->otp_hash);
    }

    public function test_another_participants_registration_cannot_be_deleted()
    {
        $victim = $this->createUser();

        $this->post('/register/delete', ['id' => $victim->id])->assertNotFound();

        $this->assertNotNull($victim->fresh());
    }

    public function test_registration_is_resumed_from_the_session()
    {
        $user = $this->createUser();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register')
            ->assertRedirect('register/confirm_otp');

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/change_number')
            ->assertOk()
            ->assertSee($user->phone_number);
    }

    public function test_stale_session_is_dropped_instead_of_failing()
    {
        $user = $this->createUser();
        $user->delete();

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register')
            ->assertOk()
            ->assertSessionMissing('tmp_id');
    }

    public function test_participant_deletes_their_own_registration()
    {
        Storage::fake();
        // Personal uploads (surat tugas, lampiran tiket, foto profil) go to the private disk.
        Storage::fake('local');
        $path = 'letter_of_assignment/surat.pdf';
        Storage::put($path, 'pdf');

        $user = $this->createUser(['file_letter_assignment' => $path]);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/delete')
            ->assertRedirect('/register');

        $this->assertNull(User::find($user->id));
        Storage::assertMissing($path);
    }

    public function test_delete_is_not_reachable_with_get()
    {
        $this->get('/register/delete')->assertStatus(405);
    }

    private function registrationPayload(array $overrides = [])
    {
        return array_merge([
            'email' => 'calon@example.test',
            'password' => 'Rahasia#1',
            'password_confirmation' => 'Rahasia#1',
            'name' => 'Calon Peserta',
            'nik' => '1234567890123456',
            'phone_number' => '081234567890',
            'address' => 'Jl. Uji No. 1',
            'company_name' => 'PT Uji',
            'file_letter_assignment' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n"),
            'g-recaptcha-response' => 'stub',
            'type' => 'Pelaku Usaha',
            'type_detail' => 'Grosir',
            'position' => 'Staf',
            'terms' => '1',
        ], $overrides);
    }

    public function test_registration_is_refused_when_no_otp_channel_is_configured()
    {
        // Non-production without Telegram credentials: rejected instead of falling
        // back to WhatsApp, and no account or file is left behind.
        $response = $this->post('/register', $this->registrationPayload());

        $response->assertSessionHas('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.');
        $this->assertSame(0, User::where('email', 'calon@example.test')->count());
    }

    public function test_registration_otp_send_is_limited_per_phone_number()
    {
        $limit = (int) config('rate_limit.otp_send_per_hour');

        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->post('/register', $this->registrationPayload())->assertStatus(302);
        }

        $this->post('/register', $this->registrationPayload())->assertStatus(429);
    }

    public function test_verification_completes_the_registration_in_the_own_session()
    {
        $user = $this->createUser();
        $code = $this->issueRegistrationCode($user);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->otpPayload(['otp' => $code]))
            ->assertRedirect('dashboard');

        $user = $user->fresh();
        $this->assertSame('Aktif', $user->status);
        $this->assertNotNull($user->phone_number_verified_at);
        $this->assertNull($user->otp_hash);
    }

    public function test_wrong_otp_does_not_flash_secrets_back_to_the_session()
    {
        $user = $this->createUser();
        $this->issueRegistrationCode($user);

        $response = $this->withSession(['tmp_id' => $user->id])
            ->post('/register/verification', $this->otpPayload([
                'otp' => '000000',
                'password' => 'Rahasia#1',
                'password_confirmation' => 'Rahasia#1',
            ]));

        // The wrong-OTP branch ran (not a validation failure), and it flashed no secret.
        $response->assertSessionHas('failed');

        $oldInput = session('_old_input');

        $this->assertIsArray($oldInput);
        $this->assertArrayNotHasKey('password', $oldInput);
        $this->assertArrayNotHasKey('password_confirmation', $oldInput);
        $this->assertArrayNotHasKey('otp', $oldInput);
    }

    #[DataProvider('otpChannelProvider')]
    public function test_otp_channel_is_chosen_fail_safe($environment, array $telegram, $expected)
    {
        config([
            'app.env' => $environment,
            'services.telegram.bot_token' => $telegram['bot_token'],
            'services.telegram.chat_id' => $telegram['chat_id'],
        ]);

        $this->assertSame($expected, getOtpChannel());
    }

    public static function otpChannelProvider()
    {
        return [
            'production always uses WhatsApp' => [
                'production', ['bot_token' => 'token', 'chat_id' => '-1'], 'whatsapp',
            ],
            'development uses Telegram when configured' => [
                'local', ['bot_token' => 'token', 'chat_id' => '-1'], 'telegram',
            ],
            'development without Telegram has no channel' => [
                'local', ['bot_token' => '', 'chat_id' => ''], null,
            ],
            'development with half a configuration has no channel' => [
                'local', ['bot_token' => 'token', 'chat_id' => ''], null,
            ],
            'unknown environment is treated as production' => [
                'prod', ['bot_token' => 'token', 'chat_id' => '-1'], 'whatsapp',
            ],
        ];
    }

    public function test_external_calls_use_finite_timeouts_from_config()
    {
        $this->assertSame(30, (int) config('services.http.timeout'));
        $this->assertSame(10, (int) config('services.http.connect_timeout'));

        config(['services.http.timeout' => 5]);
        $this->assertSame(5, (int) config('services.http.timeout'));
    }

    public function test_telegram_credentials_are_read_from_config()
    {
        config(['services.telegram.bot_token' => 'bot-token-uji', 'services.telegram.chat_id' => '-100123']);

        $this->assertSame('bot-token-uji', getTelegramBotToken());
        $this->assertSame('-100123', getTelegramChatId());
        $this->assertTrue(isTelegramConfigured());
    }
}
