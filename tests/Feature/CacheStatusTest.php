<?php

namespace Tests\Feature;

use App\Models\LogActivity;
use App\Models\User;
use App\Services\Settings\CacheStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

/**
 * Pengaturan -> Status Cache: Super Admin only, no Redis I/O when the page opens,
 * "Cek koneksi" pings in the OtpRedisStore order, never leaks a host, URL or
 * password, and is rate limited per account.
 *
 * Redis is faked (same approach as OtpRedisStoreTest), so no server is needed.
 */
class CacheStatusTest extends TestCase
{
    use RefreshDatabase;

    private const UPSTASH_URL = 'tls://default:upstash-rahasia-pass@rahasia-db.upstash.io:6379';
    private const LOCAL_HOST = 'redis-rahasia-host';
    private const LOCAL_PASSWORD = 'local-rahasia-pass';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
            'database.redis.otp_local.password' => null,
            'rate_limit.cache_check_per_minute' => 5,
        ]);
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'name' => 'Budi Pengelola',
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function actingAsUser(User $user): self
    {
        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function superAdmin(): User
    {
        $user = $this->user('Super Admin');
        $this->actingAsUser($user);

        return $user;
    }

    private function configureBoth(): void
    {
        config([
            'database.redis.otp_upstash.url' => self::UPSTASH_URL,
            'database.redis.otp_local.host' => self::LOCAL_HOST,
            'database.redis.otp_local.port' => 6379,
            'database.redis.otp_local.password' => self::LOCAL_PASSWORD,
        ]);
    }

    /** Fake connection whose ping succeeds, or throws the given message. */
    private function fake(?string $failure = null)
    {
        return new class($failure) {
            public $pings = 0;
            private $failure;

            public function __construct($failure)
            {
                $this->failure = $failure;
            }

            public function ping()
            {
                $this->pings++;
                if ($this->failure !== null) {
                    throw new \RuntimeException($this->failure);
                }

                return true;
            }
        };
    }

    private function candidate(array $json, string $name): array
    {
        foreach ($json['candidates'] as $candidate) {
            if ($candidate['name'] === $name) {
                return $candidate;
            }
        }
        $this->fail('Candidate '.$name.' missing');
    }

    private function assertNoSecretIn(string $text): void
    {
        foreach ([self::UPSTASH_URL, 'upstash-rahasia-pass', 'rahasia-db.upstash.io', self::LOCAL_HOST, self::LOCAL_PASSWORD] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    // ------------------------------------------------------------- akses

    public function test_non_super_admins_get_403()
    {
        Redis::shouldReceive('connection')->never();

        foreach (['Admin', 'Peserta'] as $role) {
            $this->actingAsUser($this->user($role));
            $this->get('/setting/cache/index')->assertForbidden();
            $this->postJson('/setting/cache/check')->assertForbidden();
        }
    }

    public function test_guests_are_sent_to_login()
    {
        $this->get('/setting/cache/index')->assertRedirect();
        $this->post('/setting/cache/check')->assertRedirect();
    }

    public function test_check_requires_post()
    {
        $this->superAdmin();

        $this->get('/setting/cache/check')->assertStatus(405);
    }

    public function test_the_menu_shows_status_cache_to_super_admin_only()
    {
        $this->superAdmin();
        $this->get('/setting/cache/index')->assertOk()
            ->assertSee(url('setting/cache/index'), false)
            ->assertSee('>Status Cache</a>', false);

        $this->actingAsUser($this->user('Admin'));
        $this->get('/setting/security/index')->assertOk()->assertDontSee(url('setting/cache/index'), false);
    }

    // ------------------------------------------------------------- halaman

    public function test_the_page_reads_configuration_without_pinging_redis()
    {
        $this->configureBoth();
        Redis::shouldReceive('connection')->never();
        $this->superAdmin();

        $page = $this->get('/setting/cache/index')->assertOk()
            ->assertSee('Cache aplikasi')
            ->assertSee('<b id="cache-default">array</b>', false)
            ->assertSee('Upstash')
            ->assertSee('Redis lokal')
            ->assertSee('Terkonfigurasi')
            ->assertSee('Belum dicek')
            ->assertSee('Fallback statistik landing');

        $this->assertNoSecretIn($page->getContent());
    }

    public function test_the_page_shows_unconfigured_candidates()
    {
        $this->superAdmin();

        $this->get('/setting/cache/index')->assertOk()
            ->assertSee('<span id="cache-configured-upstash">Tidak terkonfigurasi</span>', false)
            ->assertSee('<span id="cache-configured-local">Tidak terkonfigurasi</span>', false);
    }

    // ------------------------------------------------------------- cek koneksi

    public function test_upstash_answering_makes_it_active_and_skips_local()
    {
        $this->configureBoth();
        $upstash = $this->fake();
        Redis::shouldReceive('connection')->once()->with('otp_upstash')->andReturn($upstash);
        $this->superAdmin();

        $json = $this->postJson('/setting/cache/check')->assertOk()
            ->assertJsonStructure(['cache_default', 'redis_active', 'candidates' => [['name', 'label', 'configured', 'status', 'latency_ms', 'error_kind']], 'checked_at'])
            ->assertJson(['cache_default' => 'array', 'redis_active' => 'upstash'])
            ->json();

        $this->assertSame(1, $upstash->pings);
        $this->assertSame('ok', $this->candidate($json, 'upstash')['status']);
        $this->assertIsInt($this->candidate($json, 'upstash')['latency_ms']);
        $this->assertNull($this->candidate($json, 'upstash')['error_kind']);
        $this->assertSame('skipped', $this->candidate($json, 'local')['status']);
        $this->assertTrue($this->candidate($json, 'local')['configured']);
    }

    public function test_falls_back_to_local_when_upstash_fails()
    {
        $this->configureBoth();
        Redis::shouldReceive('connection')->with('otp_upstash')->andReturn($this->fake('Connection timed out [tls://rahasia-db.upstash.io:6379]'));
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($this->fake());
        $this->superAdmin();

        $json = $this->postJson('/setting/cache/check')->assertOk()->assertJson(['redis_active' => 'local'])->json();

        $upstash = $this->candidate($json, 'upstash');
        $this->assertSame('failed', $upstash['status']);
        $this->assertSame('timeout', $upstash['error_kind']);
        $this->assertNull($upstash['latency_ms']);
        $this->assertSame('ok', $this->candidate($json, 'local')['status']);
    }

    public function test_nothing_configured_means_none_without_any_ping()
    {
        Redis::shouldReceive('connection')->never();
        $this->superAdmin();

        $json = $this->postJson('/setting/cache/check')->assertOk()->assertJson(['redis_active' => 'none'])->json();

        foreach (['upstash', 'local'] as $name) {
            $this->assertFalse($this->candidate($json, $name)['configured']);
            $this->assertSame('skipped', $this->candidate($json, $name)['status']);
        }
    }

    public function test_all_failing_means_none()
    {
        $this->configureBoth();
        Redis::shouldReceive('connection')->with('otp_upstash')->andReturn($this->fake('WRONGPASS invalid username-password pair upstash-rahasia-pass'));
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($this->fake('Connection refused [tcp://'.self::LOCAL_HOST.':6379]'));
        $this->superAdmin();

        $response = $this->postJson('/setting/cache/check')->assertOk()->assertJson(['redis_active' => 'none']);
        $json = $response->json();

        $this->assertSame('auth', $this->candidate($json, 'upstash')['error_kind']);
        $this->assertSame('refused', $this->candidate($json, 'local')['error_kind']);
        $this->assertNoSecretIn($response->getContent());
    }

    public function test_only_the_local_redis_configured_is_checked()
    {
        config(['database.redis.otp_local.host' => self::LOCAL_HOST, 'database.redis.otp_local.port' => 6379]);
        Redis::shouldReceive('connection')->once()->with('otp_local')->andReturn($this->fake());
        $this->superAdmin();

        $json = $this->postJson('/setting/cache/check')->assertOk()->assertJson(['redis_active' => 'local'])->json();
        $this->assertFalse($this->candidate($json, 'upstash')['configured']);
        $this->assertSame('skipped', $this->candidate($json, 'upstash')['status']);
    }

    public function test_responses_and_logs_never_hold_a_host_url_or_password()
    {
        $this->configureBoth();
        Redis::shouldReceive('connection')->with('otp_upstash')->andReturn($this->fake('Connection timed out ['.self::UPSTASH_URL.']'));
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($this->fake('ERR invalid password '.self::LOCAL_PASSWORD.' at '.self::LOCAL_HOST));
        $this->superAdmin();

        $response = $this->postJson('/setting/cache/check')->assertOk();
        $this->assertNoSecretIn($response->getContent());
        $this->assertNoSecretIn($this->get('/setting/cache/index')->assertOk()->getContent());

        $logs = LogActivity::pluck('subject')->implode("\n");
        $this->assertStringContainsString('Cek koneksi cache gagal | connection: otp_upstash | error: timeout', $logs);
        $this->assertStringContainsString('Cek koneksi cache gagal | connection: otp_local | error: auth', $logs);
        $this->assertStringContainsString('Cek koneksi cache: redis aktif none', $logs);
        $this->assertNoSecretIn($logs);
    }

    public function test_error_kinds()
    {
        $this->assertSame('timeout', CacheStatus::errorKind(new \RuntimeException('Operation timed out')));
        $this->assertSame('auth', CacheStatus::errorKind(new \RuntimeException('NOAUTH Authentication required.')));
        $this->assertSame('refused', CacheStatus::errorKind(new \RuntimeException('Connection refused [tcp://x:6379]')));
        $this->assertSame('other', CacheStatus::errorKind(new \RuntimeException('php_network_getaddresses: getaddrinfo failed')));
    }

    // ------------------------------------------------------------- rate limit

    public function test_the_sixth_check_within_a_minute_gets_429()
    {
        $this->superAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/setting/cache/check')->assertOk();
        }
        $this->postJson('/setting/cache/check')->assertStatus(429)
            ->assertJson(['message' => 'Terlalu sering, coba lagi sebentar.']);
    }

    public function test_the_limit_is_per_account()
    {
        $this->superAdmin();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/setting/cache/check')->assertOk();
        }
        $this->postJson('/setting/cache/check')->assertStatus(429);

        $this->superAdmin();
        $this->postJson('/setting/cache/check')->assertOk();
    }
}
