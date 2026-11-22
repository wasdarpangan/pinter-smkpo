<?php

namespace Tests\Feature;

use App\Jobs\SendCredentialChangeNotice;
use App\Models\Apps;
use App\Models\LogActivity;
use App\Models\User;
use App\Services\Settings\AppCredentials;
use App\Services\Settings\AppSettingCache;
use App\Services\Siasn\EmployeeLookup;
use App\Services\Siasn\SiasnBaseUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengaturan -> SIASN: base URL, username, password dari Pengaturan (terenkripsi)
 * didahulukan atas env bila username dan password terisi; satu set dari satu sumber;
 * validasi base URL; konfirmasi password, log, notifikasi, tombol hapus; tes koneksi.
 */
class SiasnSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const NIP = '199001012020121001';
    private const SECRETS = ['user-siasn-rahasia', 'pass-siasn-rahasia', 'token-siasn-rahasia', 'env-user-rahasia', 'env-pass-rahasia'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'siasn.base_url' => 'https://siasn-env.test/',
            'siasn.username' => '',
            'siasn.password' => '',
            'whatsapp.api_key' => '',
            'mail.mailers.smtp.host' => null,
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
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

    private function envCredentials(): void
    {
        config(['siasn.username' => 'env-user-rahasia', 'siasn.password' => 'env-pass-rahasia']);
        app(AppCredentials::class)->forget();
    }

    private function storeSiasn(?string $baseUrl, ?string $username, ?string $password): void
    {
        Apps::first()->forceFill(['siasn_base_url' => $baseUrl, 'siasn_username' => $username, 'siasn_password' => $password])->save();
        app(AppCredentials::class)->forget();
    }

    private function fakeGateway(string $host, bool $loginOk = true): void
    {
        Http::fake([
            $host.'/gateway/api/v2/auth/login' => $loginOk
                ? Http::response(['status' => 'OK', 'access_token' => 'token-siasn-rahasia'])
                : Http::response(['status' => 'ERROR', 'message' => 'invalid credentials'], 401),
            $host.'/gateway/api/v2/employee/*' => Http::response(['data' => ['nip' => self::NIP, 'namalengkap' => 'Budi Santoso']]),
            '*' => Http::response('', 500),
        ]);
    }

    private function lastLogs(int $count = 10): string
    {
        return LogActivity::orderBy('created_at', 'desc')->limit($count)->pluck('subject')->implode("\n");
    }

    private function assertNoSecretIn(string $text): void
    {
        foreach (self::SECRETS as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    // ------------------------------------------------------------- prioritas

    public function test_complete_settings_win_over_env()
    {
        $this->envCredentials();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');

        $this->assertSame([
            'base_url' => 'https://siasn-db.test/',
            'username' => 'user-siasn-rahasia',
            'password' => 'pass-siasn-rahasia',
            'source' => AppCredentials::SOURCE_DATABASE,
        ], app(AppCredentials::class)->siasn());
        $this->assertSame('https://siasn-db.test/', getUrlEndPoinSiasn());
    }

    public function test_settings_without_a_base_url_use_the_env_base_url()
    {
        $this->envCredentials();
        $this->storeSiasn(null, 'user-siasn-rahasia', 'pass-siasn-rahasia');

        $siasn = app(AppCredentials::class)->siasn();
        $this->assertSame('https://siasn-env.test/', $siasn['base_url']);
        $this->assertSame('user-siasn-rahasia', $siasn['username']);
        $this->assertSame(AppCredentials::SOURCE_DATABASE, $siasn['source']);
    }

    public function test_incomplete_settings_fall_back_to_the_whole_env_set()
    {
        $this->envCredentials();

        // Username only, password only, password of spaces only: env set, never the saved base URL.
        foreach ([['user-siasn-rahasia', null], [null, 'pass-siasn-rahasia'], ['user-siasn-rahasia', '   '], ['   ', 'pass-siasn-rahasia']] as [$username, $password]) {
            $this->storeSiasn('https://siasn-db.test/', $username, $password);

            $this->assertSame([
                'base_url' => 'https://siasn-env.test/',
                'username' => 'env-user-rahasia',
                'password' => 'env-pass-rahasia',
                'source' => AppCredentials::SOURCE_ENV,
            ], app(AppCredentials::class)->siasn());
        }
    }

    public function test_a_saved_base_url_is_never_paired_with_env_credentials_on_the_wire()
    {
        $this->envCredentials();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', null);
        $this->fakeGateway('siasn-env.test');

        $this->assertSame('OK', app(EmployeeLookup::class)->find(self::NIP)['status']);

        Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), 'siasn-db.test'));
        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-env.test/gateway/api/v2/auth/login'
            && $request['username'] === 'env-user-rahasia');
    }

    public function test_nothing_configured_keeps_the_current_lookup_behaviour()
    {
        Http::fake();

        $this->assertNull(app(AppCredentials::class)->siasnSource());
        $this->assertSame(['status' => 'ERROR', 'error' => EmployeeLookup::ERROR_AUTH], app(EmployeeLookup::class)->find(self::NIP));
        Http::assertNothingSent();
    }

    public function test_login_and_lookup_use_the_same_base_url_with_the_saved_set()
    {
        $this->envCredentials();
        $this->storeSiasn('https://siasn-db.test/api', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-db.test/api');

        $this->assertSame('OK', app(EmployeeLookup::class)->find(self::NIP)['status']);

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-db.test/api/gateway/api/v2/auth/login'
            && $request['username'] === 'user-siasn-rahasia' && $request['password'] === 'pass-siasn-rahasia');
        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-db.test/api/gateway/api/v2/employee/'.self::NIP
            && $request->hasHeader('Authorization', 'Bearer token-siasn-rahasia'));
        Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), 'siasn-env.test'));
    }

    public function test_a_rejected_login_never_switches_to_env()
    {
        $this->envCredentials();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-db.test', false);

        $this->assertSame(['status' => 'ERROR', 'error' => EmployeeLookup::ERROR_AUTH], app(EmployeeLookup::class)->find(self::NIP));
        Http::assertSentCount(1);
        Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), 'siasn-env.test'));
    }

    public function test_login_is_https_only()
    {
        config(['siasn.base_url' => 'http://siasn-env.test/']);
        $this->envCredentials();
        Http::fake();

        $this->assertSame(['status' => 'ERROR', 'error' => EmployeeLookup::ERROR_AUTH], app(EmployeeLookup::class)->find(self::NIP));
        Http::assertNothingSent();
    }

    public function test_a_saved_base_url_edited_directly_to_loopback_is_never_used()
    {
        DB::table('apps')->update(['siasn_base_url' => 'https://127.0.0.1/']);
        Apps::first()->forceFill(['siasn_username' => 'user-siasn-rahasia', 'siasn_password' => 'pass-siasn-rahasia'])->save();
        app(AppCredentials::class)->forget();
        Http::fake();

        $this->assertSame(['status' => 'ERROR', 'error' => EmployeeLookup::ERROR_AUTH], app(EmployeeLookup::class)->find(self::NIP));
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------- enkripsi

    public function test_saved_username_and_password_are_encrypted_and_never_shown_again()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/siasn/update', [
            'siasn_base_url' => 'https://siasn-db.test/',
            'siasn_username' => 'user-siasn-rahasia',
            'siasn_password' => 'pass-siasn-rahasia',
            'current_password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect('setting/siasn/index');

        $raw = DB::table('apps')->first();
        $this->assertSame('https://siasn-db.test/', $raw->siasn_base_url);
        $this->assertNotSame('user-siasn-rahasia', $raw->siasn_username);
        $this->assertNotSame('pass-siasn-rahasia', $raw->siasn_password);
        $this->assertSame('user-siasn-rahasia', Crypt::decryptString($raw->siasn_username));
        $this->assertSame('pass-siasn-rahasia', Crypt::decryptString($raw->siasn_password));
        $this->assertSame('pass-siasn-rahasia', app(AppCredentials::class)->siasn()['password']);

        $page = $this->get('/setting/siasn/index')->assertOk()->assertSee('Tersimpan - kosongkan bila tidak diubah');
        $this->assertNoSecretIn($page->getContent());
    }

    public function test_a_password_is_saved_exactly_as_typed()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/siasn/update', ['siasn_username' => ' user-siasn-rahasia ', 'siasn_password' => ' pass-siasn-rahasia ', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertSame('user-siasn-rahasia', Apps::first()->siasn_username);
        $this->assertSame(' pass-siasn-rahasia ', Apps::first()->siasn_password);
    }

    public function test_empty_secret_fields_keep_the_stored_values()
    {
        Queue::fake();
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');

        $this->post('/setting/siasn/update', ['siasn_base_url' => 'https://siasn-baru.test/', 'siasn_username' => '', 'siasn_password' => '', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $fresh = Apps::first();
        $this->assertSame('https://siasn-baru.test/', $fresh->siasn_base_url);
        $this->assertSame('user-siasn-rahasia', $fresh->siasn_username);
        $this->assertSame('pass-siasn-rahasia', $fresh->siasn_password);
    }

    public function test_the_redis_cache_holds_no_plain_siasn_value()
    {
        $redis = new class {
            public $data = [];

            public function ping()
            {
                return true;
            }

            public function get($key)
            {
                return $this->data[$key] ?? null;
            }

            public function set($key, $value, $mode = null, $ttl = null)
            {
                $this->data[$key] = $value;
            }

            public function del($key)
            {
                unset($this->data[$key]);
            }
        };
        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => 6379]);
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($redis);
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');

        $this->assertSame('user-siasn-rahasia', app(AppCredentials::class)->siasn()['username']);

        $key = app(AppSettingCache::class)->key('apps');
        $this->assertArrayHasKey($key, $redis->data);
        $this->assertNoSecretIn($redis->data[$key]);
        $this->assertStringNotContainsString('siasn-db.test', $redis->data[$key]);
        $this->assertSame('pass-siasn-rahasia', app(AppSettingCache::class)->get('apps')['siasn_password']);

        // A fresh request reads the cache, not the database.
        DB::table('apps')->update(['siasn_username' => null, 'siasn_password' => null]);
        $this->app->forgetScopedInstances();
        $this->assertSame('pass-siasn-rahasia', app(AppCredentials::class)->siasn()['password']);
    }

    // -------------------------------------------------------- validasi URL

    public static function acceptedUrls(): array
    {
        return [
            'domain' => ['https://siasn.pom.go.id/'],
            'domain with path and port' => ['https://siasn.pom.go.id:8443/gateway-root'],
            'private 10.x' => ['https://10.20.30.40/'],
            'private 172.16.x' => ['https://172.16.5.4/'],
            'private 172.31.x' => ['https://172.31.255.1/'],
            'private 192.168.x' => ['https://192.168.1.10:8443/'],
            'public ip' => ['https://203.0.113.10/'],
            'uppercase scheme' => ['HTTPS://siasn.pom.go.id/'],
            'ipv6 unique local' => ['https://[fd00::10]/'],
        ];
    }

    #[DataProvider('acceptedUrls')]
    public function test_accepted_base_urls(string $url)
    {
        $this->assertNull(SiasnBaseUrl::problem($url));
    }

    public static function refusedUrls(): array
    {
        return [
            'http' => ['http://siasn.pom.go.id/'],
            'no scheme' => ['siasn.pom.go.id'],
            'ftp' => ['ftp://siasn.pom.go.id/'],
            'localhost' => ['https://localhost/'],
            'sub.localhost' => ['https://siasn.localhost/'],
            'loopback' => ['https://127.0.0.1/'],
            'loopback range' => ['https://127.10.0.1:8443/'],
            'ipv6 loopback' => ['https://[::1]/'],
            'ipv4 mapped loopback' => ['https://[::ffff:127.0.0.1]/'],
            'link-local metadata' => ['https://169.254.169.254/'],
            'ipv6 link-local' => ['https://[fe80::1]/'],
            'unspecified' => ['https://0.0.0.0/'],
            'ipv6 unspecified' => ['https://[::]/'],
            'docker app' => ['https://app/'],
            'docker web' => ['https://web:8080/'],
            'docker redis' => ['https://redis/'],
            'docker app trailing dot' => ['https://app./'],
            'decimal ip' => ['https://2130706433/'],
            'short ip' => ['https://127.1/'],
            'hex ip' => ['https://0x7f.0.0.1/'],
            'userinfo' => ['https://user:pass@siasn.pom.go.id/'],
            'userinfo without password' => ['https://user@siasn.pom.go.id/'],
            'query' => ['https://siasn.pom.go.id/?x=1'],
            'fragment' => ['https://siasn.pom.go.id/#x'],
            'space' => ['https://siasn.pom.go.id /'],
            'backslash' => ['https://siasn.pom.go.id\\@evil.test/'],
            'empty host' => ['https:///path'],
        ];
    }

    #[DataProvider('refusedUrls')]
    public function test_refused_base_urls(string $url)
    {
        $this->assertNotNull(SiasnBaseUrl::problem($url));
    }

    public function test_a_refused_base_url_is_not_saved()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/siasn/update', ['siasn_base_url' => 'https://169.254.169.254/', 'siasn_username' => 'user-siasn-rahasia', 'siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'password'])
            ->assertSessionHasErrors('siasn_base_url');

        $this->assertNull(Apps::first()->siasn_base_url);
        $this->assertNull(Apps::first()->siasn_username);
        // Secrets are never flashed back into the session.
        $this->assertNull(session()->getOldInput('siasn_username'));
        $this->assertNull(session()->getOldInput('siasn_password'));
        Queue::assertNothingPushed();
    }

    // ------------------------------------------------------------- pengaman

    public function test_a_wrong_password_saves_nothing()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/siasn/update', ['siasn_base_url' => 'https://siasn-db.test/', 'siasn_username' => 'user-siasn-rahasia', 'siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'salah'])
            ->assertRedirect()
            ->assertSessionHasErrors(['current_password' => 'Password salah. Tidak ada perubahan kredensial SIASN yang disimpan.'])
            ->assertSessionHas('credential_dialog', 'save');

        $fresh = Apps::first();
        $this->assertNull($fresh->siasn_base_url);
        $this->assertNull($fresh->siasn_username);
        $this->assertNull($fresh->siasn_password);
        Queue::assertNothingPushed();
        $this->assertStringContainsString('Konfirmasi password gagal saat mengubah kredensial SIASN', $this->lastLogs());
        $this->assertNull(session()->getOldInput('siasn_password'));
    }

    public function test_failed_confirmations_are_rate_limited()
    {
        Queue::fake();
        $user = $this->superAdmin();
        RateLimiter::clear('credential-confirm:'.$user->id);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/setting/siasn/update', ['siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'salah']);
        }
        $this->post('/setting/siasn/update', ['siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'password'])
            ->assertSessionHasErrors('current_password');

        $this->assertNull(Apps::first()->siasn_password);
    }

    public function test_a_confirmed_change_is_logged_and_announced_without_values()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/siasn/update', ['siasn_base_url' => 'https://siasn-db.test/', 'siasn_username' => 'user-siasn-rahasia', 'siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $logs = $this->lastLogs();
        $this->assertStringContainsString('Super Admin Budi Pengelola mengubah kredensial SIASN: siasn_base_url, siasn_username, siasn_password', $logs);
        $this->assertNoSecretIn($logs);
        $this->assertStringNotContainsString('siasn-db.test', $logs);

        Queue::assertPushed(SendCredentialChangeNotice::class, function (SendCredentialChangeNotice $job) {
            $payload = $job->payload();
            $this->assertNoSecretIn(json_encode($payload));

            return $payload['set'] === 'SIASN' && $payload['action'] === 'mengubah'
                && $payload['fields'] === ['siasn_base_url', 'siasn_username', 'siasn_password']
                && $payload['previous_smtp'] === null;
        });
    }

    public function test_the_notice_email_reaches_verified_super_admins_without_values()
    {
        Mail::fake();
        config(['mail.default' => 'array']);
        $actor = $this->superAdmin();
        $actor->forceFill(['email_verified_at' => now()])->save();
        $other = $this->user('Super Admin');
        $other->forceFill(['email_verified_at' => now()])->save();
        $unverified = $this->user('Super Admin');
        $unverified->forceFill(['email_verified_at' => null])->save();

        $this->post('/setting/siasn/update', ['siasn_password' => 'pass-siasn-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        Mail::assertSent(\App\Mail\OtpMail::class, 2);
        Mail::assertSent(\App\Mail\OtpMail::class, fn ($mail) => $mail->hasTo($other->email));
        Mail::assertNotSent(\App\Mail\OtpMail::class, fn ($mail) => $mail->hasTo($unverified->email));

        $message = SendCredentialChangeNotice::message(['set' => 'SIASN', 'action' => 'mengubah', 'fields' => ['siasn_password'], 'actor' => 'Budi Pengelola', 'at' => '19-11-2026 21:05 WIB']);
        $html = $message->render();
        $this->assertStringContainsString('Kredensial SIASN', $message->subject ?? $html);
        $this->assertStringContainsString('siasn_password', $html);
        $this->assertNoSecretIn($html);
    }

    public function test_saving_without_changes_asks_nothing_and_records_nothing()
    {
        Queue::fake();
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');

        $this->post('/setting/siasn/update', ['siasn_base_url' => 'https://siasn-db.test/'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Tidak ada perubahan kredensial SIASN.');

        Queue::assertNothingPushed();
    }

    public function test_the_clear_button_empties_the_set_and_returns_to_env()
    {
        Queue::fake();
        $this->superAdmin();
        $this->envCredentials();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->assertSame(AppCredentials::SOURCE_DATABASE, app(AppCredentials::class)->siasnSource());

        $this->post('/setting/siasn/clear_credentials', ['current_password' => 'salah'])
            ->assertSessionHasErrors('current_password')
            ->assertSessionHas('credential_dialog', 'clear');
        $this->assertSame('user-siasn-rahasia', Apps::first()->siasn_username);

        $this->post('/setting/siasn/clear_credentials', ['current_password' => 'password'])
            ->assertRedirect('setting/siasn/index')
            ->assertSessionHas('success', 'Isian kredensial SIASN dihapus. Aplikasi kini memakai kredensial SIASN dari environment bila tersedia.');

        $raw = DB::table('apps')->first();
        $this->assertNull($raw->siasn_base_url);
        $this->assertNull($raw->siasn_username);
        $this->assertNull($raw->siasn_password);
        $this->assertSame(AppCredentials::SOURCE_ENV, app(AppCredentials::class)->siasnSource());
        $this->assertStringContainsString('menghapus isian kredensial SIASN di Pengaturan (kembali ke environment): siasn_base_url, siasn_username, siasn_password', $this->lastLogs());
        Queue::assertPushed(SendCredentialChangeNotice::class, fn (SendCredentialChangeNotice $job) => $job->payload()['action'] === 'menghapus');
    }

    // ------------------------------------------------------------ halaman

    public function test_the_page_shows_the_three_statuses_and_the_base_url_in_use()
    {
        $this->superAdmin();

        $this->get('/setting/siasn/index')->assertOk()->assertSee('Belum dikonfigurasi')->assertSee('https://siasn-env.test/');

        $this->envCredentials();
        $this->get('/setting/siasn/index')->assertOk()
            ->assertSee('Yang dipakai: <b>environment</b> (isian di halaman ini kosong atau tidak lengkap)', false)
            ->assertSee('https://siasn-env.test/');

        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $page = $this->get('/setting/siasn/index')->assertOk()
            ->assertSee('Yang dipakai: <b>isian di halaman ini</b>', false)
            ->assertSee('https://siasn-db.test/')
            ->assertSee('Hapus isian, gunakan environment');
        $this->assertNoSecretIn($page->getContent());
    }

    public function test_the_menu_shows_siasn_for_super_admin()
    {
        $this->superAdmin();

        $this->get('/setting/siasn/index')->assertSee(url('setting/siasn/index'), false)->assertSee('>SIASN</a>', false);
    }

    public function test_non_super_admins_get_403()
    {
        foreach (['Admin', 'Peserta'] as $role) {
            $this->actingAsUser($this->user($role));
            $this->get('/setting/siasn/index')->assertForbidden();
            $this->post('/setting/siasn/update', ['siasn_username' => 'x', 'siasn_password' => 'y', 'current_password' => 'password'])->assertForbidden();
            $this->post('/setting/siasn/clear_credentials', ['current_password' => 'password'])->assertForbidden();
            $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-db.test/'])->assertForbidden();
        }

        $this->assertNull(Apps::first()->siasn_username);
    }

    // -------------------------------------------------------- tes koneksi

    public function test_connection_test_success_saves_nothing_and_leaks_no_token()
    {
        $this->superAdmin();
        $this->fakeGateway('siasn-form.test');

        $response = $this->post('/setting/siasn/test_connection', [
            'siasn_base_url' => 'https://siasn-form.test/',
            'siasn_username' => 'user-siasn-rahasia',
            'siasn_password' => 'pass-siasn-rahasia',
        ])->assertOk()->assertExactJson(['status' => 'OK', 'message' => 'Berhasil']);

        $this->assertNoSecretIn($response->getContent());
        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-form.test/gateway/api/v2/auth/login' && $request['password'] === 'pass-siasn-rahasia');
        $raw = DB::table('apps')->first();
        $this->assertNull($raw->siasn_base_url);
        $this->assertNull($raw->siasn_username);
        $this->assertNull($raw->siasn_password);
        $this->assertStringContainsString('Tes koneksi SIASN ke siasn-form.test: berhasil', $this->lastLogs());
        $this->assertNoSecretIn($this->lastLogs());
    }

    public function test_connection_test_rejected_and_unreachable()
    {
        $this->superAdmin();
        $this->fakeGateway('siasn-form.test', false);

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-form.test/', 'siasn_username' => 'u', 'siasn_password' => 'p'])
            ->assertOk()->assertExactJson(['status' => 'ERROR', 'message' => 'Gagal: autentikasi ditolak oleh SIASN.']);

        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('cURL error 7'));
        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-form.test/', 'siasn_username' => 'u', 'siasn_password' => 'p'])
            ->assertOk()->assertExactJson(['status' => 'ERROR', 'message' => 'Gagal: tidak dapat terhubung ke server SIASN.']);

        $this->assertStringContainsString('Tes koneksi SIASN ke siasn-form.test: gagal', $this->lastLogs());
    }

    private const DIFFERENT_URL_MESSAGE = 'Gagal: isi username dan password untuk menguji base URL lain.';

    public function test_stored_secrets_are_never_sent_to_a_different_base_url()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        Http::fake();

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://attacker.example/', 'siasn_username' => '', 'siasn_password' => ''])
            ->assertOk()->assertExactJson(['status' => 'ERROR', 'message' => self::DIFFERENT_URL_MESSAGE]);

        Http::assertNothingSent();
        $this->assertStringContainsString('Tes koneksi SIASN: gagal', $this->lastLogs(1));
        $this->assertStringNotContainsString('attacker.example', $this->lastLogs(1));
    }

    public function test_a_typed_username_with_the_stored_password_cannot_reach_a_different_base_url()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        Http::fake();

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://attacker.example/', 'siasn_username' => 'user-lain', 'siasn_password' => ''])
            ->assertExactJson(['status' => 'ERROR', 'message' => self::DIFFERENT_URL_MESSAGE]);

        Http::assertNothingSent();
    }

    public function test_a_typed_password_with_the_stored_username_cannot_reach_a_different_base_url()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        Http::fake();

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://attacker.example/', 'siasn_username' => '', 'siasn_password' => 'pass-lain'])
            ->assertExactJson(['status' => 'ERROR', 'message' => self::DIFFERENT_URL_MESSAGE]);

        Http::assertNothingSent();
    }

    public function test_stored_secrets_are_used_for_the_same_base_url_written_differently()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/api/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-db.test/api');

        foreach (['https://siasn-db.test/api/', 'HTTPS://SIASN-DB.TEST/api', ' https://Siasn-Db.test/api// '] as $url) {
            $this->post('/setting/siasn/test_connection', ['siasn_base_url' => $url, 'siasn_username' => '', 'siasn_password' => ''])
                ->assertExactJson(['status' => 'OK', 'message' => 'Berhasil']);
        }

        Http::assertSentCount(3);
        Http::assertSent(fn (HttpRequest $request) => strtolower($request->url()) === 'https://siasn-db.test/api/gateway/api/v2/auth/login'
            && $request['username'] === 'user-siasn-rahasia' && $request['password'] === 'pass-siasn-rahasia');
        $this->assertStringContainsString('Tes koneksi SIASN ke siasn-db.test: berhasil', $this->lastLogs(1));
    }

    public function test_an_empty_form_base_url_tests_the_active_base_url_with_stored_secrets()
    {
        $this->superAdmin();
        // Base URL column empty: the active base URL is SIASN_BASE_URL.
        $this->storeSiasn(null, 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-env.test');

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => '', 'siasn_username' => '', 'siasn_password' => ''])
            ->assertExactJson(['status' => 'OK', 'message' => 'Berhasil']);

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-env.test/gateway/api/v2/auth/login'
            && $request['password'] === 'pass-siasn-rahasia');
    }

    public function test_typed_credentials_may_test_any_allowed_base_url()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-baru.test:8443');

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-baru.test:8443/root', 'siasn_username' => 'user-baru', 'siasn_password' => 'pass-baru'])
            ->assertOk();

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn-baru.test:8443/root/gateway/api/v2/auth/login'
            && $request['username'] === 'user-baru' && $request['password'] === 'pass-baru');
        Http::assertNotSent(fn (HttpRequest $request) => $request['password'] === 'pass-siasn-rahasia');
    }

    public function test_the_activity_log_holds_the_target_host_and_no_secret()
    {
        $this->superAdmin();
        $this->storeSiasn('https://siasn-db.test:8443/rahasia-path/', 'user-siasn-rahasia', 'pass-siasn-rahasia');
        $this->fakeGateway('siasn-db.test:8443/rahasia-path');

        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-db.test:8443/rahasia-path/'])
            ->assertExactJson(['status' => 'OK', 'message' => 'Berhasil']);

        $log = $this->lastLogs(1);
        $this->assertStringContainsString('Tes koneksi SIASN ke siasn-db.test:8443: berhasil', $log);
        $this->assertStringNotContainsString('rahasia-path', $log);
        $this->assertNoSecretIn($this->lastLogs());
    }

    public function test_connection_test_without_any_secret_sends_nothing()
    {
        $this->superAdmin();
        $this->envCredentials();
        Http::fake();

        // Same base URL as in use, nothing typed and nothing stored (env credentials are never used here).
        $this->post('/setting/siasn/test_connection', ['siasn_base_url' => 'https://siasn-env.test/'])
            ->assertExactJson(['status' => 'ERROR', 'message' => 'Gagal: username dan password SIASN belum diisi.']);
        Http::assertNothingSent();
    }

    public function test_connection_test_validates_the_base_url_before_sending()
    {
        $this->superAdmin();
        Http::fake();

        foreach (['http://siasn-form.test/', 'https://127.0.0.1/', 'https://redis/', 'https://u:p@siasn-form.test/'] as $url) {
            $this->post('/setting/siasn/test_connection', ['siasn_base_url' => $url, 'siasn_username' => 'u', 'siasn_password' => 'p'])
                ->assertOk()->assertJson(['status' => 'ERROR']);
        }
        Http::assertNothingSent();
    }

    public function test_connection_test_is_rate_limited()
    {
        $user = $this->superAdmin();
        RateLimiter::clear('siasn-connection-test:'.$user->id);
        $this->fakeGateway('siasn-form.test');
        $form = ['siasn_base_url' => 'https://siasn-form.test/', 'siasn_username' => 'u', 'siasn_password' => 'p'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/setting/siasn/test_connection', $form)->assertOk();
        }
        $this->post('/setting/siasn/test_connection', $form)->assertStatus(429)->assertJson(['status' => 'ERROR']);
        Http::assertSentCount(5);
    }

    public function test_connection_test_requires_post()
    {
        $this->superAdmin();

        $this->get('/setting/siasn/test_connection')->assertStatus(405);
    }
}
