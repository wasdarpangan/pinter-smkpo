<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Login form, logout and the password reset entry points: attempts are rate
 * limited, reCAPTCHA is required in production, logout needs POST, and only
 * the OTP reset flow is reachable.
 */
class LoginHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia#1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'rate_limit.login_per_minute' => 3,
            'rate_limit.login_per_minute_per_ip' => 5,
        ]);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => bcrypt(self::PASSWORD),
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    public function test_repeated_wrong_passwords_for_one_account_are_limited()
    {
        $user = $this->user();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', ['username' => $user->email, 'password' => 'Salah#123'])
                ->assertRedirect('/login')
                ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');
        }

        // The limit applies even with the right password, and says how long to wait.
        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('/login')
            ->assertSessionHas('failed', fn ($message) => str_starts_with($message, 'Terlalu banyak percobaan login.'));
        $this->assertNull(session('id'));

        // The same username in other letter case or with spaces counts as the same account.
        $this->post('/login', ['username' => '  '.strtoupper($user->email), 'password' => self::PASSWORD])
            ->assertSessionHas('failed', fn ($message) => str_starts_with($message, 'Terlalu banyak percobaan login.'));

        // Another account from the same IP is not blocked by this account's limit.
        $other = $this->user();
        $this->post('/login', ['username' => $other->email, 'password' => self::PASSWORD])->assertRedirect('dashboard');

        // After a minute the account can log in again.
        $this->travel(61)->seconds();
        $this->post('/logout');
        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])->assertRedirect('dashboard');
    }

    public function test_many_logins_from_one_ip_are_limited()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'tidak-ada-'.$i.'@example.com', 'password' => 'Salah#123'])
                ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');
        }

        $this->post('/login', ['username' => 'lain@example.com', 'password' => 'Salah#123'])
            ->assertSessionHas('failed', fn ($message) => str_starts_with($message, 'Terlalu banyak percobaan login.'));

        // Another IP is not affected.
        $user = $this->user();
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('dashboard');
    }

    public static function productionEnvironments(): array
    {
        return [['production'], ['prod'], ['Production'], ['']];
    }

    #[DataProvider('productionEnvironments')]
    public function test_recaptcha_is_required_in_every_production_like_environment(string $env)
    {
        config(['app.env' => $env]);
        $user = $this->user();

        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('g-recaptcha-response');
        $this->assertNull(session('id'));
    }

    public function test_recaptcha_is_not_required_outside_production()
    {
        foreach (['local', 'development', 'staging', 'testing'] as $env) {
            config(['app.env' => $env]);
            $this->post('/logout');
            $this->post('/login', ['username' => $this->user()->email, 'password' => self::PASSWORD])->assertRedirect('dashboard');
        }
    }

    public function test_unknown_and_blocked_accounts_still_check_a_password_hash()
    {
        $this->assertFalse(Cache::has($this->dummyHashKey()));

        $this->post('/login', ['username' => 'tidak-ada@example.com', 'password' => 'Salah#123'])
            ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');
        $this->assertTrue(Cache::has($this->dummyHashKey()));

        // A blocked account with the right password answers like a wrong password.
        $blocked = $this->user(['status' => 'Tidak Aktif']);
        $this->post('/login', ['username' => $blocked->email, 'password' => self::PASSWORD])
            ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');
        $this->assertNull(session('id'));
    }

    private function dummyHashKey(): string
    {
        return 'login:dummy-password-hash:'.config('hashing.driver').':'.config('hashing.bcrypt.rounds');
    }

    public function test_logout_requires_post_and_starts_a_new_session()
    {
        $user = $this->user();
        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD])->assertRedirect('dashboard');
        $this->assertSame($user->id, session('id'));

        $this->get('/logout')->assertStatus(405);
        $this->assertSame($user->id, session('id'));

        $sessionId = session()->getId();
        $token = session()->token();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertNull(session('id'));
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertGuest();
    }

    public function test_the_logout_link_submits_a_form_with_a_csrf_token()
    {
        $user = $this->user();
        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD]);

        $html = $this->get('/profile/index')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<form[^>]*method="POST"[^>]*action="'.preg_quote(url('logout'), '#').'"[^>]*id="logout-form"#', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringNotContainsString('href="'.url('logout').'"', $html);
    }

    public function test_an_expired_logout_form_goes_to_the_login_page()
    {
        $user = $this->user();
        $this->post('/login', ['username' => $user->email, 'password' => self::PASSWORD]);

        // The CSRF check is skipped in tests; turn it back on for this request.
        $this->app->instance('env', 'staging');
        $this->post('/logout', ['_token' => 'kedaluwarsa'])->assertRedirect('/login');
        $this->assertSame($user->id, session('id'));
    }

    public function test_only_the_otp_password_reset_is_reachable()
    {
        // Lupa Password page (OTP request form) stays at the same URL.
        $this->get('/password/reset')->assertOk()->assertSee(url('password/send_otp'), false);

        // Reset-by-email-link and password confirm routes are gone.
        $this->post('/password/email', ['email' => 'a@example.com'])->assertNotFound();
        $this->get('/password/reset/abc')->assertNotFound();
        $this->post('/password/reset', ['token' => 'x', 'email' => 'a@example.com', 'password' => 'a', 'password_confirmation' => 'a'])->assertStatus(405);
        $this->get('/password/confirm')->assertNotFound();
        $this->post('/password/confirm')->assertNotFound();

        // Registration is still available.
        $this->get('/register')->assertOk();
    }
}
