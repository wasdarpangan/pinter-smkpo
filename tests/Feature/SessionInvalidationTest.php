<?php

namespace Tests\Feature;

use App\Models\LogActivity;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * A successful password reset ends every session that was opened before it,
 * rotates the remember token and leaves an audit line.
 */
class SessionInvalidationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia#1';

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
            'password' => bcrypt(self::PASSWORD),
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes));
    }

    private function protectedPage()
    {
        // Smallest route behind the auth-session middleware.
        return $this->get('/get/device-wa');
    }

    public function test_login_stores_the_current_session_version()
    {
        $user = $this->user();

        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])->assertRedirect('dashboard');

        $this->assertSame(1, (int) session('session_version'));
        $this->protectedPage()->assertOk();
    }

    public function test_password_reset_ends_older_sessions()
    {
        $user = $this->user();
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        // A session that was opened before the reset (version 1).
        $this->withSession(['id' => $user->id, 'session_version' => 1])->get('/get/device-wa')->assertOk();

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/update_otp', [
                'otp' => $code,
                'password' => 'Baru#1234',
                'password_confirmation' => 'Baru#1234',
                'g-recaptcha-response' => 'stub',
            ])
            ->assertRedirect('/login');

        $user = $user->fresh();
        $this->assertSame(2, (int) $user->session_version);

        // The old session no longer matches and is sent back to the login page.
        $this->withSession(['id' => $user->id, 'session_version' => 1])
            ->get('/get/device-wa')
            ->assertRedirect('/login')
            ->assertSessionHas('failed', 'Sesi Anda sudah berakhir karena perubahan kredensial akun. Silakan login kembali.');

        // A session with the new version keeps working.
        $this->withSession(['id' => $user->id, 'session_version' => 2])->get('/get/device-wa')->assertOk();
    }

    public function test_password_reset_rotates_the_remember_token_and_logs_it()
    {
        $user = $this->user(['remember_token' => 'token-lama']);
        $code = app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $this->withSession(['reset_phone' => $user->phone_number])
            ->post('/password/update_otp', [
                'otp' => $code,
                'password' => 'Baru#1234',
                'password_confirmation' => 'Baru#1234',
                'g-recaptcha-response' => 'stub',
            ])
            ->assertRedirect('/login');

        $user = $user->fresh();
        $this->assertNotSame('token-lama', $user->remember_token);
        $this->assertTrue(Hash::check('Baru#1234', $user->password));
        $this->assertNotNull(LogActivity::where('subject', 'Reset password berhasil')->first());
    }

    public function test_session_without_a_version_adopts_the_current_one()
    {
        $user = $this->user();

        // Sessions created before this feature have no session_version key.
        $this->withSession(['id' => $user->id])->get('/get/device-wa')->assertOk();

        $this->assertSame(1, (int) session('session_version'));
    }

    public function test_request_without_a_session_is_rejected()
    {
        $this->protectedPage()->assertRedirect('/login');
    }
}
