<?php

namespace Tests\Feature;

use App\Models\Apps;
use App\Models\User;
use App\Services\Settings\AppCredentials;
use App\Services\Settings\AppSettingCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

/**
 * Kredensial WatZap dan SMTP: isian Pengaturan (database, terenkripsi) dulu, lalu env,
 * dengan cache Redis terenkripsi (TTL 60 menit) yang dibersihkan saat disimpan.
 */
class AppCredentialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'whatsapp.api_key' => '',
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
        ]);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create([
            'role' => 'Super Admin',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();

        $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);

        return $user;
    }

    private function rawApps()
    {
        return DB::table('apps')->first();
    }

    private function fakeRedis()
    {
        return new class {
            public $data = [];
            public $commands = [];
            public $down = false;

            public function ping()
            {
                if ($this->down) {
                    throw new \RuntimeException('redis down');
                }

                return true;
            }

            public function get($key)
            {
                $this->commands[] = ['get', $key];

                return $this->data[$key] ?? null;
            }

            public function set($key, $value, $mode = null, $ttl = null)
            {
                $this->data[$key] = $value;
                $this->commands[] = ['set', $key, $mode, $ttl];
            }

            public function del($key)
            {
                if ($this->down) {
                    throw new \RuntimeException('redis down');
                }
                unset($this->data[$key]);
                $this->commands[] = ['del', $key];
            }
        };
    }

    private function useLocalRedis($fake): void
    {
        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => 6379]);
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($fake);
    }

    // --------------------------------------------- enkripsi di database

    public function test_saved_whatsapp_keys_are_encrypted_and_never_shown_again()
    {
        $this->superAdmin();
        $apps = Apps::first();

        $this->post('/setting/watzap/update', [
            'current_password' => 'password',
            'id' => $apps->id,
            'api_key_watzap' => 'api-key-rahasia-123',
            'number_key_watzap' => 'number-key-rahasia-456',
        ])->assertRedirect('setting/watzap/index');

        $raw = $this->rawApps();
        $this->assertNotSame('api-key-rahasia-123', $raw->api_key_watzap);
        $this->assertSame('api-key-rahasia-123', Crypt::decryptString($raw->api_key_watzap));
        $this->assertSame('number-key-rahasia-456', Crypt::decryptString($raw->number_key_watzap));

        $this->get('/setting/watzap/index')->assertOk()
            ->assertDontSee('api-key-rahasia-123')
            ->assertDontSee('number-key-rahasia-456')
            ->assertSee('Tersimpan - kosongkan bila tidak diubah');
    }

    public function test_saving_without_the_secret_fields_keeps_the_stored_values()
    {
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama', 'password_mail' => 'smtp-lama'])->save();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'api_key_watzap' => '', 'number_key_watzap' => ''])
            ->assertSessionHasNoErrors();
        $this->post('/setting/app/update', ['current_password' => 'password', 'id' => $apps->id, 'name' => 'PINTeR SMKPO', 'host_mail' => 'smtp.contoh.id', 'password_mail' => ''])
            ->assertSessionHasNoErrors();

        $fresh = Apps::first();
        $this->assertSame('key-lama', $fresh->api_key_watzap);
        $this->assertSame('number-lama', $fresh->number_key_watzap);
        $this->assertSame('smtp-lama', $fresh->password_mail);
        $this->assertSame('smtp.contoh.id', $fresh->host_mail);
    }

    public function test_whatsapp_keys_are_required_while_nothing_is_stored()
    {
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => Apps::first()->id])
            ->assertSessionHasErrors(['api_key_watzap', 'number_key_watzap']);
    }

    public function test_the_smtp_password_is_encrypted_and_not_shown_again()
    {
        $this->superAdmin();
        $apps = Apps::first();

        $this->post('/setting/app/update', [
            'current_password' => 'password',
            'id' => $apps->id,
            'name' => 'PINTeR SMKPO',
            'host_mail' => 'smtp.contoh.id',
            'user_mail' => 'noreply@contoh.id',
            'password_mail' => 'smtp-rahasia-789',
            'port_mail' => 587,
        ])->assertRedirect('setting/app/index');

        $raw = $this->rawApps();
        $this->assertSame('smtp-rahasia-789', Crypt::decryptString($raw->password_mail));
        $this->assertSame('smtp.contoh.id', $raw->host_mail);

        $this->get('/setting/app/index')->assertOk()->assertDontSee('smtp-rahasia-789');
    }

    public function test_an_undecryptable_value_reads_as_empty_instead_of_failing()
    {
        // Ciphertext made with another APP_KEY.
        $otherKey = new \Illuminate\Encryption\Encrypter(str_repeat('x', 32), 'AES-256-CBC');
        DB::table('apps')->update(['api_key_watzap' => $otherKey->encryptString('key-lama')]);

        $this->assertNull(Apps::first()->api_key_watzap);
        $this->assertNull(app(AppCredentials::class)->watzap());

        $this->superAdmin();
        $this->get('/setting/watzap/index')->assertOk();
    }

    public function test_plaintext_left_from_before_encryption_is_still_used_and_flagged()
    {
        DB::table('apps')->update(['api_key_watzap' => 'plain-key-rahasia', 'number_key_watzap' => 'plain-number', 'password_mail' => 'plain-pass']);
        \Illuminate\Support\Facades\Log::spy();

        $this->assertSame(
            ['api_key' => 'plain-key-rahasia', 'number_key' => 'plain-number', 'source' => AppCredentials::SOURCE_DATABASE],
            app(AppCredentials::class)->watzap()
        );
        $this->assertSame('plain-pass', Apps::first()->password_mail);

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) {
            $logged = json_encode([$message, $context]);

            return str_contains($message, 'plaintext') && !str_contains($logged, 'plain-key-rahasia');
        });

        $this->superAdmin();
        $this->get('/setting/watzap/index')->assertOk()
            ->assertSee('Kredensial masih tersimpan sebagai plaintext (api_key_watzap, number_key_watzap)')
            ->assertDontSee('plain-key-rahasia');
        $this->get('/setting/app/index')->assertOk()
            ->assertSee('Kredensial masih tersimpan sebagai plaintext (password_mail)')
            ->assertDontSee('plain-pass');
    }

    public function test_saving_the_settings_encrypts_leftover_plaintext()
    {
        DB::table('apps')->update(['api_key_watzap' => 'plain-key', 'number_key_watzap' => 'plain-number']);
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => Apps::first()->id, 'api_key_watzap' => 'plain-key', 'number_key_watzap' => 'plain-number'])
            ->assertSessionHasNoErrors();

        $raw = $this->rawApps();
        $this->assertSame('plain-key', Crypt::decryptString($raw->api_key_watzap));
        $this->assertSame('plain-number', Crypt::decryptString($raw->number_key_watzap));
        $this->get('/setting/watzap/index')->assertOk()->assertDontSee('masih tersimpan sebagai plaintext');
    }

    public function test_the_migration_encrypts_existing_plaintext_and_can_run_again()
    {
        DB::table('apps')->update(['api_key_watzap' => 'plain-key', 'number_key_watzap' => 'plain-number', 'password_mail' => 'plain-pass']);
        $migration = require database_path('migrations/2026_11_09_000000_encrypt_credentials_in_apps_table.php');

        $migration->up();
        $first = $this->rawApps();
        $migration->up();
        $second = $this->rawApps();

        $this->assertSame('plain-key', Crypt::decryptString($first->api_key_watzap));
        $this->assertSame('plain-number', Crypt::decryptString($first->number_key_watzap));
        $this->assertSame('plain-pass', Crypt::decryptString($first->password_mail));
        $this->assertSame($first->api_key_watzap, $second->api_key_watzap, 'already encrypted values are left as they are');
    }

    // ------------------------------------------------- database -> env

    public function test_the_stored_api_key_wins_over_the_env_one()
    {
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-db'])->save();
        config(['whatsapp.api_key' => 'key-env']);
        $credentials = $this->stubCheckingKey($this->twoLicenses());

        $this->assertSame('key-db', getWatzapApiKey());
        $this->assertSame(
            ['api_key' => 'key-db', 'number_key' => 'number-db', 'source' => AppCredentials::SOURCE_DATABASE],
            $credentials->watzap()
        );
        $this->assertSame(AppCredentials::SOURCE_DATABASE, $credentials->watzapSource());
        // The env key is not even looked up at the gateway.
        $credentials->shouldNotHaveReceived('checkingKey');
    }

    public function test_the_env_api_key_is_used_when_the_stored_one_is_empty()
    {
        Apps::first()->forceFill(['api_key_watzap' => '  ', 'number_key_watzap' => null])->save();
        config(['whatsapp.api_key' => 'key-env']);

        $this->assertSame('key-env', getWatzapApiKey());
        $this->assertSame(AppCredentials::SOURCE_ENV, app(AppCredentials::class)->watzapSource());
    }

    public function test_the_stored_keys_are_used_as_a_pair_when_env_is_empty()
    {
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-db'])->save();
        config(['whatsapp.api_key' => '   ']);

        $this->assertSame(
            ['api_key' => 'key-db', 'number_key' => 'number-db', 'source' => AppCredentials::SOURCE_DATABASE],
            app(AppCredentials::class)->watzap()
        );
    }

    public function test_nothing_configured_means_no_credentials()
    {
        $this->assertNull(app(AppCredentials::class)->watzap());
        $this->assertNull(getWatzapApiKey());
    }

    public function test_the_env_api_key_uses_its_cached_number_key_never_the_stored_one()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        // A stored number key without a stored API key is never paired with the env key.
        Apps::first()->forceFill(['api_key_watzap' => null, 'number_key_watzap' => 'number-db'])->save();
        config(['whatsapp.api_key' => 'key-env']);

        $cache = app(AppSettingCache::class);
        $cache->put('watzap_number_key', ['fingerprint' => hash('sha256', 'key-env'), 'number_key' => 'number-env']);

        $this->assertSame('number-env', app(AppCredentials::class)->watzap()['number_key']);
    }

    public function test_smtp_comes_from_the_settings_when_mail_host_is_empty()
    {
        Apps::first()->forceFill(['host_mail' => 'smtp.db.test', 'port_mail' => 2525, 'user_mail' => 'user-db', 'password_mail' => 'pass-db'])->save();
        config(['mail.mailers.smtp.host' => null, 'mail.mailers.smtp.port' => 587]);

        $credentials = app(AppCredentials::class);
        $this->assertSame(AppCredentials::SOURCE_DATABASE, $credentials->mailSource());
        $this->assertSame('smtp.db.test', config('mail.mailers.smtp.host'));
        $this->assertSame(2525, config('mail.mailers.smtp.port'));
        $this->assertSame('user-db', config('mail.mailers.smtp.username'));
        $this->assertSame('pass-db', config('mail.mailers.smtp.password'));
    }

    public function test_smtp_from_the_settings_wins_over_env_without_mixing()
    {
        Apps::first()->forceFill(['host_mail' => 'smtp.db.test', 'port_mail' => null, 'user_mail' => null, 'password_mail' => 'pass-db'])->save();
        config([
            'mail.mailers.smtp.host' => 'smtp.env.test',
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.username' => 'user-env',
            'mail.mailers.smtp.password' => 'pass-env',
        ]);

        $this->assertSame(AppCredentials::SOURCE_DATABASE, app(AppCredentials::class)->mailSource());
        $this->assertSame('smtp.db.test', config('mail.mailers.smtp.host'));
        $this->assertSame('pass-db', config('mail.mailers.smtp.password'));
        // An empty port falls back to MAIL_PORT; the user is never taken from env.
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertNull(config('mail.mailers.smtp.username'));
    }

    public function test_smtp_from_env_is_left_untouched_when_host_mail_is_empty()
    {
        Apps::first()->forceFill(['host_mail' => ' ', 'user_mail' => 'user-db', 'password_mail' => 'pass-db'])->save();
        config(['mail.mailers.smtp.host' => 'smtp.env.test', 'mail.mailers.smtp.username' => 'user-env', 'mail.mailers.smtp.password' => 'pass-env']);

        $this->assertSame(AppCredentials::SOURCE_ENV, app(AppCredentials::class)->mailSource());
        $this->assertSame('smtp.env.test', config('mail.mailers.smtp.host'));
        $this->assertSame('user-env', config('mail.mailers.smtp.username'));
        $this->assertSame('pass-env', config('mail.mailers.smtp.password'));
    }

    public function test_smtp_is_not_configured_when_both_sources_are_empty()
    {
        config(['mail.mailers.smtp.host' => null]);

        $this->assertNull(app(AppCredentials::class)->mailSource());
        $this->assertNull(app(AppCredentials::class)->activeSmtp());
    }

    public function test_a_long_running_worker_switches_back_to_env_when_the_settings_are_cleared()
    {
        Apps::first()->forceFill(['host_mail' => 'smtp.db.test', 'password_mail' => 'pass-db'])->save();
        config(['mail.mailers.smtp.host' => 'smtp.env.test', 'mail.mailers.smtp.password' => 'pass-env']);
        $credentials = app(AppCredentials::class);
        $this->assertSame('smtp.db.test', $credentials->activeSmtp()['host']);

        Apps::first()->forceFill(['host_mail' => null, 'password_mail' => null])->save();
        $credentials->forget();

        $this->assertSame(AppCredentials::SOURCE_ENV, $credentials->mailSource());
        $this->assertSame('smtp.env.test', config('mail.mailers.smtp.host'));
        $this->assertSame('pass-env', config('mail.mailers.smtp.password'));
    }

    // ------------------------------------------------------ cache Redis

    public function test_the_redis_cache_holds_no_plain_secret_and_expires_in_an_hour()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        Apps::first()->forceFill(['api_key_watzap' => 'key-db-rahasia', 'number_key_watzap' => 'number-db'])->save();

        $this->assertSame('key-db-rahasia', getWatzapApiKey());

        $key = app(AppSettingCache::class)->key('apps');
        $this->assertArrayHasKey($key, $redis->data);
        $this->assertStringNotContainsString('key-db-rahasia', $redis->data[$key]);
        $this->assertContains(['set', $key, 'EX', 3600], $redis->commands);
    }

    public function test_the_cached_values_are_used_without_reading_the_database()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        app(AppSettingCache::class)->put('apps', ['api_key_watzap' => 'key-dari-cache', 'number_key_watzap' => 'number-dari-cache']);

        $this->assertSame('key-dari-cache', getWatzapApiKey());
    }

    public function test_an_unreadable_cache_entry_is_dropped_and_the_database_is_used()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-db'])->save();
        $key = app(AppSettingCache::class)->key('apps');
        $redis->data[$key] = 'isi-rusak';

        $this->assertSame('key-db', getWatzapApiKey());
        $this->assertContains(['del', $key], $redis->commands);
    }

    public function test_redis_down_falls_back_to_the_database()
    {
        $redis = $this->fakeRedis();
        $redis->down = true;
        $this->useLocalRedis($redis);
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-db'])->save();

        $this->assertSame('key-db', getWatzapApiKey());
    }

    public function test_saving_the_settings_clears_the_cache_so_new_values_apply_at_once()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();
        $this->assertSame('key-lama', getWatzapApiKey());

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'api_key_watzap' => 'key-baru', 'number_key_watzap' => 'number-baru'])
            ->assertSessionMissing('warning');

        $this->assertArrayNotHasKey(app(AppSettingCache::class)->key('apps'), $redis->data);
        $this->assertSame('key-baru', app(AppCredentials::class)->watzap()['api_key']);
    }

    public function test_a_failed_cache_clear_warns_the_super_admin()
    {
        $redis = $this->fakeRedis();
        $redis->down = true;
        $this->useLocalRedis($redis);
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'api_key_watzap' => 'key-baru', 'number_key_watzap' => 'number-baru'])
            ->assertSessionHas('warning');
        $this->assertSame('key-baru', Apps::first()->api_key_watzap);
    }

    // ------------------------------------- lisensi aktif (nomor pengirim)

    /** checking_key response with two numbers: the first connected, the second not. */
    private function twoLicenses(): array
    {
        return ['status' => 200, 'data' => ['expires_on' => '2027-01-01', 'licenses_key' => [
            ['key' => 'number-satu', 'wa_number' => '6281111111111', 'is_connected' => true],
            ['key' => 'number-dua', 'wa_number' => '6282222222222', 'is_connected' => false],
        ]]];
    }

    /** Replace the gateway call with a fixed checking_key response. */
    private function stubCheckingKey(array $response)
    {
        $credentials = \Mockery::mock(AppCredentials::class, [app(AppSettingCache::class)])->makePartial();
        $credentials->shouldReceive('checkingKey')->andReturn($response);
        $this->app->instance(AppCredentials::class, $credentials);

        return $credentials;
    }

    public function test_the_saved_number_key_selects_its_own_license()
    {
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => ' number-dua '])->save();
        $credentials = $this->stubCheckingKey($this->twoLicenses());

        $this->assertSame('number-dua', $credentials->activeLicense($this->twoLicenses())['key']);
        // the number checked at registration is the second one, which is disconnected
        $this->assertSame(['status' => 'ERROR', 'message' => 'Whatsapp Disconnect'], getWhatsapp('081234567890'));
        // and send_message uses the same key
        $this->assertSame('number-dua', $credentials->watzap()['number_key']);
        $this->assertSame('number-dua', getWatzapSendMessagePayload('081234567890', 'Kode')['number_key']);

        $this->superAdmin();
        $this->get('/setting/watzap/info')->assertOk()->assertExactJson([
            'status' => 'OK',
            'source' => AppCredentials::SOURCE_DATABASE,
            'message' => null,
            'wa_number' => '6282222222222',
            'expires_on' => '2027-01-01',
            'is_connected' => false,
        ]);
    }

    public function test_stored_keys_with_spaces_are_sent_trimmed()
    {
        DB::table('apps')->update([
            'api_key_watzap' => Crypt::encryptString(' key-db '),
            'number_key_watzap' => Crypt::encryptString("  number-db\t"),
        ]);

        $this->assertSame(
            ['api_key' => 'key-db', 'number_key' => 'number-db', 'source' => AppCredentials::SOURCE_DATABASE],
            app(AppCredentials::class)->watzap()
        );
        $this->assertSame([
            'api_key' => 'key-db',
            'number_key' => 'number-db',
            'wait_until_send' => 1,
            'phone_no' => '081234567890',
            'message' => 'Kode OTP',
        ], getWatzapSendMessagePayload('081234567890', 'Kode OTP'));
    }

    public function test_a_stored_api_key_of_only_spaces_counts_as_not_configured()
    {
        DB::table('apps')->update(['api_key_watzap' => Crypt::encryptString('   '), 'number_key_watzap' => Crypt::encryptString('number-db')]);

        $this->assertNull(app(AppCredentials::class)->watzap());
    }

    public function test_the_env_api_key_uses_the_first_license()
    {
        config(['whatsapp.api_key' => 'key-env']);
        // Only a number key stored (no API key): env is used and its first license, never number-dua.
        Apps::first()->forceFill(['api_key_watzap' => null, 'number_key_watzap' => 'number-dua'])->save();
        $credentials = $this->stubCheckingKey($this->twoLicenses());

        $this->assertSame('number-satu', $credentials->watzap()['number_key']);

        $this->superAdmin();
        $this->get('/setting/watzap/info')->assertOk()
            ->assertJson(['source' => AppCredentials::SOURCE_ENV, 'wa_number' => '6281111111111', 'is_connected' => true, 'message' => null]);
    }

    public function test_a_saved_number_key_missing_from_the_account_is_not_connected()
    {
        Apps::first()->forceFill(['api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-lain'])->save();
        $credentials = $this->stubCheckingKey($this->twoLicenses());

        $this->assertNull($credentials->activeLicense($this->twoLicenses()));
        $this->assertSame(['status' => 'ERROR', 'message' => 'Whatsapp Disconnect'], getWhatsapp('081234567890'));

        $this->superAdmin();
        $this->get('/setting/watzap/info')->assertOk()->assertJson([
            'message' => 'Number key tidak ditemukan pada akun WatZap ini',
            'wa_number' => null,
            'is_connected' => false,
        ]);
    }

    // ------------------------------------------------------- rotasi key

    public function test_a_new_api_key_requires_a_new_number_key()
    {
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'api_key_watzap' => 'key-baru'])
            ->assertSessionHasErrors(['number_key_watzap' => 'Number key wajib diisi ulang saat API key diganti.']);

        $fresh = Apps::first();
        $this->assertSame('key-lama', $fresh->api_key_watzap);
        $this->assertSame('number-lama', $fresh->number_key_watzap);
    }

    public function test_a_new_api_key_with_its_number_key_is_saved_encrypted_and_clears_the_cache()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();
        $this->assertSame('key-lama', getWatzapApiKey());

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'api_key_watzap' => 'key-baru', 'number_key_watzap' => 'number-baru'])
            ->assertSessionHasNoErrors();

        $raw = $this->rawApps();
        $this->assertSame('key-baru', Crypt::decryptString($raw->api_key_watzap));
        $this->assertSame('number-baru', Crypt::decryptString($raw->number_key_watzap));
        $this->assertArrayNotHasKey(app(AppSettingCache::class)->key('apps'), $redis->data);
    }

    public function test_only_the_number_key_can_be_changed()
    {
        $this->superAdmin();
        $apps = Apps::first();
        $apps->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['current_password' => 'password', 'id' => $apps->id, 'number_key_watzap' => 'number-baru'])
            ->assertSessionHasNoErrors();

        $fresh = Apps::first();
        $this->assertSame('key-lama', $fresh->api_key_watzap);
        $this->assertSame('number-baru', $fresh->number_key_watzap);
    }
}
