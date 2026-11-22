<?php

namespace Tests\Feature;

use App\Jobs\SendCredentialChangeNotice;
use App\Mail\OtpMail;
use App\Models\Apps;
use App\Models\LogActivity;
use App\Models\User;
use App\Services\Settings\AppCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Kredensial SMTP/WatZap di Pengaturan: konfirmasi password, Log Aktivitas tanpa
 * nilai, email ke semua Super Admin, tombol "Hapus isian, gunakan environment",
 * dan teks status sumber di kedua halaman.
 */
class CredentialChangeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETS = ['smtp.rahasia.test', 'user-rahasia', 'pass-rahasia', 'key-rahasia', 'number-rahasia'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'whatsapp.api_key' => '',
            'mail.mailers.smtp.host' => null,
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
        ]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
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

    private function superAdmin(array $attributes = []): User
    {
        $user = $this->user('Super Admin', array_merge(['name' => 'Budi Pengelola'], $attributes));
        $this->actingAsUser($user);

        return $user;
    }

    private function smtpForm(array $overrides = []): array
    {
        return array_merge([
            'id' => Apps::first()->id,
            'name' => Apps::first()->name ?: 'PINTeR SMKPO',
            'host_mail' => 'smtp.rahasia.test',
            'user_mail' => 'user-rahasia',
            'password_mail' => 'pass-rahasia',
            'port_mail' => 587,
        ], $overrides);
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

    // ------------------------------------------------- konfirmasi password

    public function test_a_wrong_password_saves_nothing_on_the_smtp_page()
    {
        Mail::fake();
        $this->superAdmin();
        $before = Apps::first();

        $this->post('/setting/app/update', $this->smtpForm(['name' => 'Nama Baru', 'current_password' => 'salah']))
            ->assertRedirect()
            ->assertSessionHasErrors(['current_password' => 'Password salah. Tidak ada perubahan kredensial SMTP yang disimpan.'])
            ->assertSessionHas('credential_dialog', 'save');

        $fresh = Apps::first();
        $this->assertSame($before->name, $fresh->name, 'other settings in the same submit are not saved either');
        $this->assertNull($fresh->host_mail);
        $this->assertNull($fresh->password_mail);
        Mail::assertNothingSent();
        $this->assertStringContainsString('Konfirmasi password gagal saat mengubah kredensial SMTP', $this->lastLogs());
        // Secrets are never flashed back into the form.
        $this->assertNull(session()->getOldInput('password_mail'));
        $this->assertNull(session()->getOldInput('current_password'));
    }

    public function test_a_missing_password_saves_nothing_on_the_watzap_page()
    {
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia'])
            ->assertSessionHasErrors('current_password');

        $this->assertNull(Apps::first()->api_key_watzap);
    }

    public function test_a_wrong_password_saves_nothing_on_the_watzap_page()
    {
        $this->superAdmin();
        Apps::first()->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'number_key_watzap' => 'number-rahasia', 'current_password' => 'salah'])
            ->assertSessionHasErrors(['current_password' => 'Password salah. Tidak ada perubahan kredensial WatZap yang disimpan.']);

        $this->assertSame('number-lama', Apps::first()->number_key_watzap);
    }

    public function test_password_confirmations_are_rate_limited()
    {
        config(['rate_limit.credential_confirm_per_15_minutes' => 3]);
        $user = $this->superAdmin();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'salah'])
                ->assertSessionHasErrors('current_password');
        }

        // Even the right password is refused while the limit holds.
        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasErrors('current_password');
        $this->assertStringContainsString('Terlalu banyak percobaan konfirmasi password', session('errors')->first('current_password'));
        $this->assertNull(Apps::first()->api_key_watzap);

        RateLimiter::clear('credential-confirm:'.$user->id);
        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('key-rahasia', Apps::first()->api_key_watzap);
    }

    public function test_saving_other_settings_needs_no_password()
    {
        Mail::fake();
        $this->superAdmin();
        Apps::first()->forceFill(['host_mail' => 'smtp.rahasia.test', 'port_mail' => 587, 'user_mail' => 'user-rahasia', 'password_mail' => 'pass-rahasia'])->save();

        // Same SMTP values as stored, empty password = unchanged: only the name changes.
        $this->post('/setting/app/update', $this->smtpForm(['name' => 'Nama Baru', 'password_mail' => '']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/app/index');

        $this->assertSame('Nama Baru', Apps::first()->name);
        $this->assertSame('pass-rahasia', Apps::first()->password_mail);
        Mail::assertNothingSent();
        $this->assertStringNotContainsString('kredensial', $this->lastLogs());
    }

    // ------------------------------------- simpan: log + notifikasi email

    public function test_a_confirmed_smtp_change_is_saved_logged_without_values_and_announced()
    {
        Mail::fake();
        $actor = $this->superAdmin();
        $other = $this->user('Super Admin');
        $unverified = $this->user('Super Admin', ['email_verified_at' => null]);
        $inactive = $this->user('Super Admin', ['status' => 'Tidak Aktif']);
        $admin = $this->user('Admin');

        $this->post('/setting/app/update', $this->smtpForm(['current_password' => 'password']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/app/index');

        $fresh = Apps::first();
        $this->assertSame('smtp.rahasia.test', $fresh->host_mail);
        $this->assertSame('pass-rahasia', $fresh->password_mail);
        $this->assertSame(AppCredentials::SOURCE_DATABASE, app(AppCredentials::class)->mailSource());

        $logs = $this->lastLogs();
        $this->assertStringContainsString('Super Admin Budi Pengelola mengubah kredensial SMTP: host, port, user, password', $logs);
        $this->assertNoSecretIn($logs);

        Mail::assertSent(OtpMail::class, 2);
        foreach ([$actor, $other] as $recipient) {
            Mail::assertSent(OtpMail::class, fn (OtpMail $mail) => $mail->hasTo($recipient->email));
        }
        foreach ([$unverified, $inactive, $admin] as $skipped) {
            Mail::assertNotSent(OtpMail::class, fn (OtpMail $mail) => $mail->hasTo($skipped->email));
        }

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) {
            $html = $mail->render();
            $this->assertNoSecretIn($html.$mail->mailSubject.$mail->intro);
            $this->assertStringContainsString('Budi Pengelola', $mail->intro);
            $this->assertStringContainsString('kredensial SMTP', $mail->intro);
            $this->assertStringContainsString('host, port, user, password', $mail->intro);
            $this->assertMatchesRegularExpression('/\d{2}-\d{2}-\d{4} \d{2}:\d{2} WIB/', $mail->intro);
            $this->assertStringContainsString('Jika bukan Anda, segera ganti password dan periksa Pengaturan', $html);
            $this->assertStringNotContainsString('Abaikan email ini', $html);

            return true;
        });
    }

    public function test_a_confirmed_watzap_change_lists_only_the_changed_fields()
    {
        Mail::fake();
        $this->superAdmin();
        Apps::first()->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertSame('number-rahasia', Apps::first()->number_key_watzap);
        $logs = $this->lastLogs();
        $this->assertStringContainsString('Super Admin Budi Pengelola mengubah kredensial WatZap: number key', $logs);
        $this->assertStringNotContainsString('API key', $logs);
        $this->assertNoSecretIn($logs);
        Mail::assertSent(OtpMail::class, fn (OtpMail $mail) => str_contains($mail->intro, 'kredensial WatZap') && str_contains($mail->intro, 'Field yang berubah: number key.'));
    }

    public function test_the_notice_goes_through_the_queue()
    {
        Queue::fake();
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendCredentialChangeNotice::class, function (SendCredentialChangeNotice $job) {
            $payload = $job->payload();

            return $payload['set'] === 'WatZap' && $payload['fields'] === ['API key', 'number key'] && $payload['previous_smtp'] === null;
        });
    }

    public function test_a_failed_notice_never_undoes_the_change()
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp mati'));
        Log::spy();
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/watzap/index');

        $this->assertSame('key-rahasia', Apps::first()->api_key_watzap);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => $message === 'Notifikasi perubahan kredensial gagal dikirim.');
        $this->assertStringContainsString('Notifikasi perubahan kredensial WatZap gagal dikirim ke 1 dari 1 Super Admin', $this->lastLogs());
    }

    // ---------------------------- SMTP mana yang mengirim notifikasi

    private function recordingJob(?array $previousSmtp = null, array $failingHosts = []): SendCredentialChangeNotice
    {
        return new class('SMTP', 'mengubah', ['host'], 'Budi', '01-01-2027 10:00 WIB', [], $previousSmtp, $failingHosts) extends SendCredentialChangeNotice {
            public $attempts = [];
            private $failingHosts;

            public function __construct($set, $action, $fields, $actor, $at, $recipients, $previousSmtp, $failingHosts)
            {
                parent::__construct($set, $action, $fields, $actor, $at, $recipients, $previousSmtp);
                $this->failingHosts = $failingHosts;
            }

            public function transportsFor(AppCredentials $credentials, ?array $previousSmtp): array
            {
                return $this->transports($credentials, $previousSmtp);
            }

            protected function send(string $email, OtpMail $mail, ?array $smtp): void
            {
                $this->attempts[] = $smtp['host'] ?? 'default';
                if (in_array($smtp['host'] ?? null, $this->failingHosts, true)) {
                    throw new \RuntimeException('gagal');
                }
            }
        };
    }

    public function test_after_an_smtp_change_the_old_smtp_is_tried_first_then_the_new_one()
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.env.test']);
        Apps::first()->forceFill(['host_mail' => 'smtp.baru.test', 'password_mail' => 'pass-baru'])->save();
        $recipient = $this->user('Super Admin');
        $previous = ['transport' => 'smtp', 'host' => 'smtp.lama.test', 'password' => 'pass-lama'];

        $job = $this->recordingJob($previous);
        $this->assertSame(['sebelum perubahan', 'saat ini'], array_keys($job->transportsFor(app(AppCredentials::class), $previous)));

        // Old SMTP works: one email, through the old SMTP only.
        $job = $this->recordingJob($previous);
        $this->setRecipients($job, [$recipient->id]);
        $job->handle(app(AppCredentials::class));
        $this->assertSame(['smtp.lama.test'], $job->attempts);

        // Old SMTP fails: the new one delivers.
        app(AppCredentials::class)->forget();
        $job = $this->recordingJob($previous, ['smtp.lama.test']);
        $this->setRecipients($job, [$recipient->id]);
        $job->handle(app(AppCredentials::class));
        $this->assertSame(['smtp.lama.test', 'smtp.baru.test'], $job->attempts);
    }

    public function test_without_an_smtp_change_the_current_smtp_sends_once()
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.env.test']);
        $recipient = $this->user('Super Admin');

        $job = $this->recordingJob(null);
        $this->setRecipients($job, [$recipient->id]);
        $job->handle(app(AppCredentials::class));

        $this->assertSame(['smtp.env.test'], $job->attempts);
    }

    private function setRecipients(SendCredentialChangeNotice $job, array $ids): void
    {
        $payload = $job->payload();
        $payload['recipients'] = $ids;
        $property = new \ReflectionProperty(SendCredentialChangeNotice::class, 'encryptedPayload');
        $property->setValue($job, \Illuminate\Support\Facades\Crypt::encryptString(json_encode($payload)));
    }

    // ------------------------ tombol "Hapus isian, gunakan environment"

    public function test_clearing_the_smtp_settings_switches_back_to_env()
    {
        Mail::fake();
        $this->superAdmin();
        Apps::first()->forceFill(['host_mail' => 'smtp.rahasia.test', 'port_mail' => 2525, 'user_mail' => 'user-rahasia', 'password_mail' => 'pass-rahasia'])->save();
        config(['mail.mailers.smtp.host' => 'smtp.env.test']);
        $this->assertSame(AppCredentials::SOURCE_DATABASE, app(AppCredentials::class)->mailSource());

        $this->post('/setting/app/clear_credentials', ['current_password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/app/index');

        $raw = \Illuminate\Support\Facades\DB::table('apps')->first();
        $this->assertNull($raw->host_mail);
        $this->assertNull($raw->port_mail);
        $this->assertNull($raw->user_mail);
        $this->assertNull($raw->password_mail);
        $this->assertSame(AppCredentials::SOURCE_ENV, app(AppCredentials::class)->mailSource());
        $this->assertSame('smtp.env.test', config('mail.mailers.smtp.host'));

        $logs = $this->lastLogs();
        $this->assertStringContainsString('Super Admin Budi Pengelola menghapus isian kredensial SMTP di Pengaturan (kembali ke environment): host, port, user, password', $logs);
        $this->assertNoSecretIn($logs);
        Mail::assertSent(OtpMail::class, fn (OtpMail $mail) => str_contains($mail->mailSubject, 'Kredensial SMTP di Pengaturan dihapus'));

        $this->get('/setting/app/index')->assertOk()
            ->assertSee('Yang dipakai: <b>environment</b> (isian di halaman ini kosong)', false)
            ->assertDontSee('Hapus isian, gunakan environment');
    }

    public function test_clearing_the_watzap_settings_switches_back_to_env_and_clears_the_cache()
    {
        Mail::fake();
        $this->superAdmin();
        Apps::first()->forceFill(['api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia'])->save();
        config(['whatsapp.api_key' => 'key-env']);
        $credentials = \Mockery::mock(AppCredentials::class, [app(\App\Services\Settings\AppSettingCache::class)])->makePartial();
        $credentials->shouldReceive('forget')->once()->passthru();
        $credentials->shouldReceive('checkingKey')->andReturn(null);
        $this->app->instance(AppCredentials::class, $credentials);

        $this->post('/setting/watzap/clear_credentials', ['current_password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/watzap/index');

        $this->assertNull(Apps::first()->api_key_watzap);
        $this->assertNull(Apps::first()->number_key_watzap);
        $this->assertSame(AppCredentials::SOURCE_ENV, $credentials->watzapSource());
        $this->assertStringContainsString('menghapus isian kredensial WatZap di Pengaturan (kembali ke environment): API key, number key', $this->lastLogs());
        Mail::assertSent(OtpMail::class);
    }

    public function test_clearing_with_a_wrong_password_keeps_everything()
    {
        Mail::fake();
        $this->superAdmin();
        Apps::first()->forceFill(['api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia'])->save();

        $this->post('/setting/watzap/clear_credentials', ['current_password' => 'salah'])
            ->assertSessionHasErrors('current_password')
            ->assertSessionHas('credential_dialog', 'clear');

        $this->assertSame('key-rahasia', Apps::first()->api_key_watzap);
        Mail::assertNothingSent();
    }

    public function test_clearing_empty_settings_changes_nothing()
    {
        Mail::fake();
        $this->superAdmin();

        $this->post('/setting/app/clear_credentials', ['current_password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Isian kredensial SMTP di halaman ini sudah kosong. Tidak ada yang diubah.');

        Mail::assertNothingSent();
    }

    public function test_an_empty_secret_field_on_save_still_means_unchanged()
    {
        $this->superAdmin();
        Apps::first()->forceFill(['api_key_watzap' => 'key-lama', 'number_key_watzap' => 'number-lama'])->save();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => '', 'number_key_watzap' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('key-lama', Apps::first()->api_key_watzap);
        $this->assertSame('number-lama', Apps::first()->number_key_watzap);
    }

    // ------------------------------------------------------ teks status

    public function test_the_smtp_page_shows_the_source_in_use()
    {
        $this->superAdmin();

        $this->get('/setting/app/index')->assertOk()->assertSee('Belum dikonfigurasi')->assertDontSee('Hapus isian, gunakan environment');

        $this->setEnvSmtpHost('smtp.env.test');
        $this->get('/setting/app/index')->assertOk()
            ->assertSee('Yang dipakai: <b>environment</b> (isian di halaman ini kosong)', false)
            ->assertDontSee('smtp.env.test');

        Apps::first()->forceFill(['host_mail' => 'smtp.rahasia.test', 'password_mail' => 'pass-rahasia'])->save();
        app(AppCredentials::class)->forget();
        $this->get('/setting/app/index')->assertOk()
            ->assertSee('Yang dipakai: <b>isian di halaman ini</b>', false)
            ->assertSee('Hapus isian, gunakan environment')
            ->assertSee('Konfirmasi password')
            ->assertDontSee('pass-rahasia');
    }

    /** MAIL_HOST as a fresh process would read it (the env snapshot is taken once per process). */
    private function setEnvSmtpHost(?string $host): void
    {
        config(['mail.mailers.smtp.host' => $host, 'mail.env_smtp' => array_merge((array) config('mail.env_smtp'), ['host' => $host])]);
        app(AppCredentials::class)->forget();
    }

    public function test_the_watzap_page_shows_the_source_in_use()
    {
        $this->superAdmin();

        $this->get('/setting/watzap/index')->assertOk()->assertSee('Belum dikonfigurasi')->assertDontSee('Hapus isian, gunakan environment');

        config(['whatsapp.api_key' => 'key-env-rahasia']);
        $this->get('/setting/watzap/index')->assertOk()
            ->assertSee('Yang dipakai: <b>environment</b> (isian di halaman ini kosong)', false)
            ->assertDontSee('key-env-rahasia');

        Apps::first()->forceFill(['api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia'])->save();
        app(AppCredentials::class)->forget();
        $this->get('/setting/watzap/index')->assertOk()
            ->assertSee('Yang dipakai: <b>isian di halaman ini</b>', false)
            ->assertSee('Hapus isian, gunakan environment')
            ->assertDontSee('key-rahasia')
            ->assertDontSee('number-rahasia');
    }

    public function test_a_failed_confirmation_reopens_the_dialog()
    {
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'salah']);

        $this->get('/setting/watzap/index')->assertOk()
            ->assertSee('data-open="save"', false)
            ->assertSee('Password salah. Tidak ada perubahan kredensial WatZap yang disimpan.');
    }

    // ------------------------- revisi: timeout, after response, reset, failed()

    public function test_the_notice_mailer_gets_the_configured_timeout()
    {
        $this->assertSame(10, SendCredentialChangeNotice::mailerConfig(['host' => 'smtp.lama.test'])['timeout'], 'default');

        config(['mail.credential_notice_timeout' => 7]);
        $smtp = SendCredentialChangeNotice::mailerConfig(['transport' => 'smtp', 'host' => 'smtp.lama.test', 'timeout' => null]);
        $this->assertSame(7, $smtp['timeout']);
        $this->assertSame('smtp.lama.test', $smtp['host']);

        // The real send() puts it on the credential_notice mailer, for old and new SMTP alike.
        Mail::shouldReceive('purge')->andReturnNull();
        $seen = [];
        Mail::shouldReceive('mailer')->with('credential_notice')->andReturnUsing(function () use (&$seen) {
            $seen[] = config('mail.mailers.credential_notice');
            throw new \RuntimeException('stop');
        });
        $job = new class('SMTP', 'mengubah', ['host'], 'Budi', '01-01-2027 10:00 WIB', []) extends SendCredentialChangeNotice {
            public function sendWith(array $smtp): void
            {
                $this->send('a@contoh.test', self::message($this->payload()), $smtp);
            }
        };
        foreach (['smtp.lama.test', 'smtp.baru.test'] as $host) {
            try {
                $job->sendWith(['transport' => 'smtp', 'host' => $host, 'timeout' => null]);
            } catch (\RuntimeException $e) {
            }
        }
        $this->assertSame([7, 7], array_column($seen, 'timeout'));
        $this->assertSame(['smtp.lama.test', 'smtp.baru.test'], array_column($seen, 'host'));
    }

    public function test_an_smtp_timeout_keeps_the_saved_credentials_and_redirects_successfully()
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('purge')->andReturnNull();
        Mail::shouldReceive('mailer')->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Connection to "smtp.lama.test:587" timed out.'));
        $this->superAdmin();
        Apps::first()->forceFill(['host_mail' => 'smtp.lama.test', 'password_mail' => 'pass-lama'])->save();

        $this->post('/setting/app/update', $this->smtpForm(['current_password' => 'password']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('setting/app/index')
            ->assertSessionHas('success');

        $this->assertSame('smtp.rahasia.test', Apps::first()->host_mail);
        $this->assertSame('pass-rahasia', Apps::first()->password_mail);
        $this->assertStringContainsString('Notifikasi perubahan kredensial SMTP gagal dikirim ke 1 dari 1 Super Admin', $this->lastLogs());
    }

    public function test_with_the_sync_queue_the_notice_runs_after_the_response()
    {
        config(['queue.default' => 'sync']);
        Bus::fake();
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        Bus::assertDispatchedAfterResponse(SendCredentialChangeNotice::class);
    }

    public function test_with_a_real_queue_the_notice_is_queued_as_before()
    {
        config(['queue.default' => 'database']);
        Bus::fake();
        $this->superAdmin();

        $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'api_key_watzap' => 'key-rahasia', 'number_key_watzap' => 'number-rahasia', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        Bus::assertDispatched(SendCredentialChangeNotice::class);
        Bus::assertNotDispatchedAfterResponse(SendCredentialChangeNotice::class);
    }

    public function test_a_successful_confirmation_resets_the_failed_attempts()
    {
        config(['rate_limit.credential_confirm_per_15_minutes' => 5]);
        Mail::fake();
        $this->superAdmin();
        $post = function (string $password) {
            return $this->post('/setting/watzap/update', ['id' => Apps::first()->id, 'number_key_watzap' => 'number-rahasia', 'api_key_watzap' => 'key-rahasia', 'current_password' => $password]);
        };

        for ($i = 0; $i < 4; $i++) {
            $post('salah')->assertSessionHasErrors('current_password');
        }
        $post('password')->assertSessionHasNoErrors();
        $post('salah')->assertSessionHasErrors(['current_password' => 'Password salah. Tidak ada perubahan kredensial WatZap yang disimpan.']);

        // Not locked: the right password still works (it would not after 5 failures in a row).
        $post('password')->assertSessionHasNoErrors();
    }

    public function test_a_job_that_cannot_be_processed_is_recorded_without_values()
    {
        Log::spy();
        $job = new SendCredentialChangeNotice('SMTP', 'mengubah', ['password'], 'Budi', '01-01-2027 10:00 WIB', [], ['host' => 'smtp.rahasia.test', 'password' => 'pass-rahasia']);
        $property = new \ReflectionProperty(SendCredentialChangeNotice::class, 'encryptedPayload');
        $property->setValue($job, 'bukan-ciphertext');

        try {
            dispatch_sync($job);
            $this->fail('the job should fail');
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
        }

        $this->assertStringContainsString('Notifikasi perubahan kredensial gagal diproses', $this->lastLogs());
        $this->assertNoSecretIn($this->lastLogs());
        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) {
            return $message === 'Job notifikasi perubahan kredensial gagal diproses.'
                && $context === ['exception' => \Illuminate\Contracts\Encryption\DecryptException::class];
        });
    }
}
