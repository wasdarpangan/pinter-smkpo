<?php

namespace Tests\Feature;

use App\Models\LogActivity;
use App\Models\User;
use App\Services\Otp\OtpRedisStore;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

/**
 * The OTP hash is mirrored in Redis (best effort) next to the database.
 *
 * These tests use a fake connection so no Redis server is needed; the live
 * Upstash/local Redis check stays on the operator To-Do.
 */
class OtpRedisStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
        ]);
    }

    private function user(): User
    {
        return User::factory()->create([
            'password' => bcrypt('Rahasia#1'),
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ]);
    }

    private function fake()
    {
        return new class {
            public $commands = [];
            public $data = [];
            public $failPing = false;

            public function ping()
            {
                if ($this->failPing) {
                    throw new \RuntimeException('redis down');
                }
                $this->commands[] = ['ping'];

                return true;
            }

            public function set($key, $value, $mode = null, $ttl = null)
            {
                $this->data[$key] = $value;
                $this->commands[] = ['set', $key, $value, $mode, $ttl];
            }

            public function get($key)
            {
                $this->commands[] = ['get', $key];

                return $this->data[$key] ?? null;
            }

            public function del($key)
            {
                unset($this->data[$key]);
                $this->commands[] = ['del', $key];
            }
        };
    }

    /** Connection configured with host + port (password may be empty). */
    private function localRedisConfigured(): void
    {
        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => 6379]);
    }

    public function test_tls_urls_are_normalized_for_laravel_eight()
    {
        $this->assertSame('tls://default:pass@host:6379', OtpRedisStore::normalizeTlsUrl('rediss://default:pass@host:6379'));
        $this->assertSame('tls://host:6379', OtpRedisStore::normalizeTlsUrl('TLS://host:6379'));
        $this->assertSame('tls://host:6379', OtpRedisStore::normalizeTlsUrl('tls://host:6379'));
        $this->assertSame('', OtpRedisStore::normalizeTlsUrl(''));
        $this->assertSame('', OtpRedisStore::normalizeTlsUrl(null));
    }

    public function test_key_carries_no_pii()
    {
        $user = $this->user();
        $key = app(OtpRedisStore::class)->key($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertStringContainsString($user->id, $key);
        $this->assertStringContainsString('otp:register_phone', $key);
        $this->assertStringContainsString('local', $key);
        $this->assertStringNotContainsString($user->phone_number, $key);
        $this->assertStringNotContainsString($user->email, $key);
    }

    public function test_upstash_is_tried_before_the_local_redis()
    {
        config([
            'database.redis.otp_upstash.url' => 'tls://upstash.example:6379',
            'database.redis.otp_local.host' => 'redis',
            'database.redis.otp_local.port' => 6379,
        ]);

        $upstash = $this->fake();
        Redis::shouldReceive('connection')->once()->with('otp_upstash')->andReturn($upstash);

        $this->assertSame('otp_upstash', app(OtpRedisStore::class)->connection());
    }

    public function test_falls_back_to_local_redis_when_upstash_is_unreachable()
    {
        config([
            'database.redis.otp_upstash.url' => 'tls://upstash.example:6379',
            'database.redis.otp_local.host' => 'redis',
            'database.redis.otp_local.port' => 6379,
        ]);

        $down = $this->fake();
        $down->failPing = true;
        $local = $this->fake();

        Redis::shouldReceive('connection')->with('otp_upstash')->andReturn($down);
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $this->assertSame('otp_local', app(OtpRedisStore::class)->connection());
    }

    public function test_no_connection_is_used_when_nothing_is_configured()
    {
        Redis::shouldReceive('connection')->never();

        $store = app(OtpRedisStore::class);
        $user = $this->user();

        $this->assertNull($store->connection());
        $this->assertNull($store->store($user, OtpService::PURPOSE_REGISTER_PHONE, 'hash', 300));
        $store->forget($user, OtpService::PURPOSE_REGISTER_PHONE);
    }

    public function test_local_redis_is_not_used_without_host_and_port()
    {
        // Host and port decide; a password is optional.
        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => null]);
        Redis::shouldReceive('connection')->never();

        $this->assertNull(app(OtpRedisStore::class)->connection());
    }

    public function test_local_redis_without_a_password_is_used()
    {
        $this->localRedisConfigured();
        config(['database.redis.otp_local.password' => null]);

        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $this->assertSame('otp_local', app(OtpRedisStore::class)->connection());
    }

    public function test_store_writes_the_hash_with_a_ttl_and_forget_deletes_the_key()
    {
        $this->localRedisConfigured();

        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $store = app(OtpRedisStore::class);
        $user = $this->user();

        $this->assertSame('otp_local', $store->store($user, OtpService::PURPOSE_REGISTER_PHONE, 'hash-hex', 300));

        $key = $store->key($user, OtpService::PURPOSE_REGISTER_PHONE);
        $this->assertSame(['set', $key, 'hash-hex', 'EX', 300], $local->commands[1]);

        $store->forget($user, OtpService::PURPOSE_REGISTER_PHONE);
        $this->assertSame(['del', $key], $local->commands[2]);
    }

    public function test_a_failing_redis_never_breaks_the_database_write()
    {
        $this->localRedisConfigured();

        $down = $this->fake();
        $down->failPing = true;
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($down);

        // OtpService writes the database row first; the Redis failure only logs.
        $otp = app(OtpService::class)->issue($this->user(), OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $otp);
    }

    public function test_issue_and_invalidate_mirror_the_hash()
    {
        $this->localRedisConfigured();

        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $user = $this->user();
        $service = app(OtpService::class);
        $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $store = app(OtpRedisStore::class);
        $key = $store->key($user, OtpService::PURPOSE_REGISTER_PHONE);
        $written = collect($local->commands)->firstWhere(0, 'set');

        $this->assertSame($key, $written[1]);
        $this->assertSame($user->fresh()->otp_hash, $written[2]);

        $service->invalidate($user->fresh());
        $this->assertSame(['del', $key], $local->commands[2]);
    }

    // ------------------------- konfirmasi OTP: Redis dulu, database fallback

    public function test_verification_confirms_against_redis_when_the_key_is_present()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $store = app(OtpRedisStore::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertSame(OtpService::RESULT_OK, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));

        $commands = collect($local->commands)->map(function ($command) {
            return is_array($command) ? $command[0] : $command;
        });

        // Redis was consulted first and the code is gone from both stores.
        $this->assertTrue($commands->contains('get'));
        $this->assertNull($user->fresh()->otp_hash);
        $this->assertArrayNotHasKey($store->key($user, OtpService::PURPOSE_REGISTER_PHONE), $local->data);
    }

    public function test_wrong_code_against_a_redis_key_still_costs_one_attempt()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $wrong = $code === '000000' ? '000001' : '000000';

        $this->assertSame(OtpService::RESULT_INVALID, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $wrong));
        $this->assertSame(1, (int) $user->fresh()->otp_attempts);
    }

    public function test_verification_falls_back_to_the_database_when_the_redis_key_is_gone()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        // Key evicted/flushed: the database still accepts the code.
        $local->data = [];

        $this->assertSame(OtpService::RESULT_OK, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_a_stale_redis_key_never_blocks_a_newer_code()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $store = app(OtpRedisStore::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        // The mirror did not follow the database (e.g. the Redis write failed).
        $local->data[$store->key($user, OtpService::PURPOSE_REGISTER_PHONE)] = str_repeat('0', 64);

        $this->assertSame(OtpService::RESULT_OK, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertArrayNotHasKey($store->key($user, OtpService::PURPOSE_REGISTER_PHONE), $local->data);
    }

    public function test_a_consumed_code_does_not_come_back_from_a_lingering_key()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $store = app(OtpRedisStore::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $key = $store->key($user, OtpService::PURPOSE_REGISTER_PHONE);

        $this->assertSame(OtpService::RESULT_OK, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));

        // The delete failed at consume time and the key is still there.
        $local->data[$key] = $user->fresh()->otp_hash ?? str_repeat('1', 64);

        $this->assertSame(OtpService::RESULT_MISSING, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    public function test_an_expired_code_is_rejected_even_while_the_redis_key_lingers()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $store = app(OtpRedisStore::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        // The fake keeps the key forever, like a Redis whose TTL was not applied.
        $this->travel((int) config('otp.ttl') + 1)->seconds();
        $this->assertArrayHasKey($store->key($user, OtpService::PURPOSE_REGISTER_PHONE), $local->data);

        $this->assertSame(OtpService::RESULT_EXPIRED, $service->verify($user->fresh(), OtpService::PURPOSE_REGISTER_PHONE, $code));
        $this->assertNull($user->fresh()->otp_hash);
    }

    public function test_the_same_code_twice_concurrently_succeeds_only_once_through_redis()
    {
        $this->localRedisConfigured();
        $local = $this->fake();
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($local);

        $service = app(OtpService::class);
        $store = app(OtpRedisStore::class);
        $user = $this->user();
        $code = $service->issue($user, OtpService::PURPOSE_REGISTER_PHONE);
        $key = $store->key($user, OtpService::PURPOSE_REGISTER_PHONE);
        $hash = $user->fresh()->otp_hash;

        $first = $user->fresh();
        $second = $user->fresh();

        $this->assertSame(OtpService::RESULT_OK, $service->verify($first, OtpService::PURPOSE_REGISTER_PHONE, $code));

        // The second request still sees the key (read before the first deleted it).
        $local->data[$key] = $hash;

        $this->assertNotSame(OtpService::RESULT_OK, $service->verify($second, OtpService::PURPOSE_REGISTER_PHONE, $code));
    }

    // ------------------------- batas waktu dan isi log kegagalan

    public function test_both_otp_connections_limit_reads_and_writes()
    {
        // Values from config/database.php as loaded at boot.
        $redis = $this->app['config']->get('database.redis');

        foreach (['otp_upstash', 'otp_local'] as $name) {
            $this->assertGreaterThan(0, $redis[$name]['timeout'] ?? 0, $name);
            $this->assertGreaterThan(0, $redis[$name]['read_write_timeout'] ?? 0, $name);
        }
    }

    public function test_the_read_write_timeout_reaches_predis_for_the_url_based_upstash_connection()
    {
        $redis = $this->app['config']->get('database.redis');
        $redis['client'] = 'predis';
        $redis['otp_upstash']['url'] = OtpRedisStore::normalizeTlsUrl('rediss://default:pass@upstash.example:6380');
        $redis['otp_local']['host'] = 'redis';
        $redis['otp_local']['port'] = 6379;

        // A fresh manager with the boot-time config; Predis connects lazily, so
        // reading the resolved parameters opens no socket.
        $manager = new RedisManager($this->app, 'predis', $redis);

        $upstash = $manager->connection('otp_upstash')->client()->getConnection()->getParameters();
        $this->assertSame('tls', $upstash->scheme);
        $this->assertSame('upstash.example', $upstash->host);
        $this->assertEquals(2, $upstash->timeout);
        $this->assertEquals(2, $upstash->read_write_timeout);

        $local = $manager->connection('otp_local')->client()->getConnection()->getParameters();
        $this->assertEquals(2, $local->read_write_timeout);
    }

    public function test_read_timeouts_are_classified_as_timeout()
    {
        $this->assertSame('timeout', OtpRedisStore::errorKind(new \RuntimeException('Error while reading line from the server. [tls://upstash.example:6380]')));
        $this->assertSame('timeout', OtpRedisStore::errorKind(new \RuntimeException('Error while reading bytes from the server. [tcp://redis:6379]')));
        $this->assertSame('timeout', OtpRedisStore::errorKind(new \RuntimeException('Connection timed out [tcp://redis:6379]')));
        $this->assertSame('auth', OtpRedisStore::errorKind(new \RuntimeException('WRONGPASS invalid username-password pair')));
        $this->assertSame('refused', OtpRedisStore::errorKind(new \RuntimeException('Connection refused [tcp://redis:6379]')));
        $this->assertSame('other', OtpRedisStore::errorKind(new \RuntimeException('redis down')));
    }

    public function test_failure_logs_hold_the_connection_and_category_but_no_host_url_or_password()
    {
        $upstashUrl = 'tls://default:upstash-rahasia-pass@rahasia-db.upstash.io:6379';
        config([
            'database.redis.otp_upstash.url' => $upstashUrl,
            'database.redis.otp_local.host' => 'redis-rahasia-host',
            'database.redis.otp_local.port' => 6379,
            'database.redis.otp_local.password' => 'local-rahasia-pass',
        ]);

        $failing = function (string $message) {
            return new class($message) {
                private $message;

                public function __construct($message)
                {
                    $this->message = $message;
                }

                public function ping()
                {
                    throw new \RuntimeException($this->message);
                }
            };
        };
        Redis::shouldReceive('connection')->with('otp_upstash')->andReturn($failing('Error while reading line from the server. ['.$upstashUrl.']'));
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($failing('ERR invalid password local-rahasia-pass [tcp://redis-rahasia-host:6379]'));

        $this->assertNull(app(OtpRedisStore::class)->connection());

        $logs = LogActivity::pluck('subject')->implode("\n");
        $this->assertStringContainsString('OTP redis mirror gagal | connection: otp_upstash | error: timeout', $logs);
        $this->assertStringContainsString('OTP redis mirror gagal | connection: otp_local | error: auth', $logs);
        foreach ([$upstashUrl, 'upstash-rahasia-pass', 'rahasia-db.upstash.io', 'redis-rahasia-host', 'local-rahasia-pass', 'tls://', 'tcp://'] as $secret) {
            $this->assertStringNotContainsString($secret, $logs);
        }
    }
}
