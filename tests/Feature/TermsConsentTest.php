<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserConsent;
use App\Services\Otp\OtpSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\Support\FakeOtpSender;
use Tests\TestCase;

/**
 * Syarat & Ketentuan / Kebijakan Privasi: wajib disetujui saat registrasi,
 * versi tercatat, dan semua role wajib menyetujui ulang versi terbaru.
 */
class TermsConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        // A channel must exist for registration; the delivery itself is stubbed.
        config(['app.env' => 'local', 'services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);
        $this->app->instance(OtpSender::class, new FakeOtpSender());
        Storage::fake();
        // Personal uploads (surat tugas, lampiran tiket, foto profil) go to the private disk.
        Storage::fake('local');
    }

    private function registrationPayload(array $overrides = []): array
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

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function loggedInAs(User $user, array $extra = [])
    {
        return $this->withSession(array_merge([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ], $extra));
    }

    // ------------------------------------------------------------ registrasi

    public function test_registration_is_refused_without_accepting_the_terms()
    {
        $payload = $this->registrationPayload();
        unset($payload['terms']);

        $this->post('/register', $payload)->assertSessionHasErrors('terms');

        $this->assertSame(0, User::where('email', 'calon@example.test')->count());
        $this->assertSame([], Storage::allFiles());
    }

    public function test_an_unchecked_or_tampered_terms_value_is_refused_by_the_server()
    {
        $this->post('/register', $this->registrationPayload(['terms' => '0']))->assertSessionHasErrors('terms');
        $this->post('/register', $this->registrationPayload(['terms' => 'tidak']))->assertSessionHasErrors('terms');

        $this->assertSame(0, User::where('email', 'calon@example.test')->count());
    }

    public function test_registration_records_the_accepted_version_and_keeps_the_otp_flow()
    {
        config(['privacy.terms.version' => '1.0']);

        $this->post('/register', $this->registrationPayload())->assertRedirect('register/confirm_otp');

        $user = User::where('email', 'calon@example.test')->firstOrFail();
        $this->assertSame('Pengajuan', $user->status);
        $this->assertSame('1.0', $user->terms_version);
        $this->assertNotNull($user->terms_accepted_at);

        $consent = UserConsent::where('user_id', $user->id)->sole();
        $this->assertSame('1.0', $consent->terms_version);
        $this->assertNotNull($consent->ip);
    }

    public function test_a_public_registration_cannot_choose_its_role_or_status()
    {
        $payload = $this->registrationPayload(['role' => 'Super Admin', 'status' => 'Aktif', 'session_version' => 99]);

        $this->post('/register', $payload)->assertRedirect('register/confirm_otp');

        $user = User::where('email', 'calon@example.test')->firstOrFail();
        $this->assertSame('Peserta', $user->role);
        $this->assertSame('Pengajuan', $user->status);
        $this->assertSame(1, (int) $user->session_version);
    }

    public function test_the_terms_choice_survives_another_validation_error()
    {
        $this->from('/register')
            ->post('/register', $this->registrationPayload(['nik' => '123']))
            ->assertSessionHasErrors('nik');

        $this->assertSame('1', session()->getOldInput('terms'));

        $this->get('/register')->assertOk()->assertSee('name="terms" value="1" id="terms" required checked', false);
    }

    public function test_the_registration_form_links_the_terms_and_privacy_policy()
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee(url('syarat-ketentuan'), false)
            ->assertSee(url('kebijakan-privasi'), false)
            ->assertSee('name="terms"', false);
    }

    // -------------------------------------------------------- halaman publik

    public static function publicPages(): array
    {
        return [
            'syarat & ketentuan' => ['/syarat-ketentuan', 'Syarat &amp; Ketentuan'],
            'kebijakan privasi' => ['/kebijakan-privasi', 'Kebijakan Privasi'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('publicPages')]
    public function test_legal_pages_are_public_and_show_version_and_effective_date(string $url, string $title)
    {
        config(['privacy.terms.version' => '2.1', 'privacy.terms.effective_date' => '2026-11-03']);

        $this->get($url)
            ->assertOk()
            ->assertSee($title, false)
            ->assertSee('Versi 2.1')
            ->assertSee('03 November 2026')
            ->assertSee('Direktorat Pengawasan Peredaran Pangan Olahan');
    }

    public function test_the_cookie_notice_is_part_of_the_public_layout()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="cookie-notice"', false)
            ->assertSee('Mengerti');
    }

    // --------------------------------------------------- persetujuan ulang

    public static function roles(): array
    {
        return [['Peserta'], ['Admin'], ['Super Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('roles')]
    public function test_an_existing_user_without_consent_must_accept_before_using_the_app(string $role)
    {
        $user = $this->user($role, ['terms_version' => null, 'terms_accepted_at' => null]);

        $this->loggedInAs($user)->get('/profile/index')->assertRedirect('persetujuan-syarat-ketentuan');
        $this->get('/persetujuan-syarat-ketentuan')->assertOk()->assertSee('Setuju dan Lanjutkan');

        $this->post('/persetujuan-syarat-ketentuan', ['terms' => '1'])->assertRedirect('dashboard');

        $this->assertSame(config('privacy.terms.version'), $user->fresh()->terms_version);
        $this->assertSame(1, UserConsent::where('user_id', $user->id)->count());
        $this->get('/profile/index')->assertOk();
    }

    public function test_a_new_terms_version_requires_consent_again()
    {
        config(['privacy.terms.version' => '1.0']);
        $user = $this->user('Peserta', ['terms_version' => '1.0']);

        $this->loggedInAs($user)->get('/profile/index')->assertOk();

        config(['privacy.terms.version' => '1.1']);
        $this->get('/profile/index')->assertRedirect('persetujuan-syarat-ketentuan');

        $this->post('/persetujuan-syarat-ketentuan', ['terms' => '1']);
        $this->assertSame('1.1', $user->fresh()->terms_version);
        $this->assertSame(['1.1'], UserConsent::where('user_id', $user->id)->pluck('terms_version')->all());
    }

    public function test_consent_requires_the_checkbox()
    {
        $user = $this->user('Peserta', ['terms_version' => null]);

        $this->loggedInAs($user)->post('/persetujuan-syarat-ketentuan', [])->assertSessionHasErrors('terms');

        $this->assertNull($user->fresh()->terms_version);
    }

    public function test_ajax_requests_get_a_json_error_instead_of_a_redirect()
    {
        $user = $this->user('Peserta', ['terms_version' => null]);

        $this->loggedInAs($user)->getJson('/get/device-wa')->assertForbidden();
    }

    public function test_an_admin_logged_in_as_a_user_cannot_accept_on_the_users_behalf()
    {
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta', ['terms_version' => null, 'terms_accepted_at' => null]);
        $session = $this->loggedInAs($user, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)]);

        // The admin can still help the user, but the page offers no consent form...
        $session->get('/profile/index')->assertOk();
        $session->get('/persetujuan-syarat-ketentuan')->assertOk()->assertDontSee('Setuju dan Lanjutkan');

        // ...and a forged submit is refused.
        $session->post('/persetujuan-syarat-ketentuan', ['terms' => '1'])->assertForbidden();

        $this->assertNull($user->fresh()->terms_version);
        $this->assertSame(0, UserConsent::count());
    }

    public function test_file_sharing_is_behind_the_consent_gate()
    {
        $user = $this->user('Peserta', ['terms_version' => null]);

        $this->actingAs($user)->loggedInAs($user)
            ->get('/file-sharing-pinter-smpko')
            ->assertRedirect('persetujuan-syarat-ketentuan');
    }

    public function test_a_deactivated_account_cannot_open_file_sharing()
    {
        $user = $this->user('Peserta', ['status' => 'Tidak Aktif']);

        $this->actingAs($user)->loggedInAs($user)
            ->get('/file-sharing-pinter-smpko')
            ->assertRedirect('/login');
    }

    public function test_guests_cannot_open_the_consent_page()
    {
        $this->get('/persetujuan-syarat-ketentuan')->assertRedirect('/login');
        $this->post('/persetujuan-syarat-ketentuan', ['terms' => '1'])->assertRedirect('/login');
    }
}
