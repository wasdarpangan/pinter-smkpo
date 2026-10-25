<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every address that can later receive an OTP email is validated with
 * email:rfc,filter, so header injection (CR/LF) and addresses mail software
 * may misread (quoted local part, domain without a dot) are rejected.
 */
class EmailAddressRuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', fn () => true);
        config(['app.env' => 'local']);
    }

    public static function badAddresses(): array
    {
        return [
            'crlf header' => ["budi@contoh.id\r\nBcc: x@evil.test"],
            'lf header' => ["budi@contoh.id\nSubject: test"],
            'quoted local part' => ['"budi santoso"@contoh.id'],
            'domain without dot' => ['budi@contoh'],
        ];
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'status' => 'Aktif',
            'role' => 'Peserta',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function asUser(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    #[DataProvider('badAddresses')]
    public function test_registration_rejects_the_address($email)
    {
        $this->post('/register', ['email' => $email, 'g-recaptcha-response' => 'stub'])
            ->assertSessionHasErrors('email');
    }

    #[DataProvider('badAddresses')]
    public function test_changing_the_registration_email_rejects_the_address($email)
    {
        $user = $this->user(['status' => 'Pengajuan', 'phone_number_verified_at' => now()]);

        $this->withSession(['tmp_id' => $user->id])
            ->post('/register/change_email', ['new_email' => $email, 'g-recaptcha-response' => 'stub'])
            ->assertSessionHasErrors('new_email');
    }

    #[DataProvider('badAddresses')]
    public function test_profile_update_rejects_the_address($email)
    {
        $user = $this->user();

        $this->asUser($user)->post('/profile/update', ['email' => $email])
            ->assertSessionHasErrors('email');
    }

    #[DataProvider('badAddresses')]
    public function test_admin_user_form_rejects_the_address($email)
    {
        $admin = $this->user(['role' => 'Super Admin']);

        $this->asUser($admin)->post('/management/user/store', ['email' => $email])
            ->assertSessionHasErrors('email');
    }

    public function test_a_normal_address_is_accepted_by_the_rule()
    {
        $this->post('/register', ['email' => 'budi.santoso+otp@kantor.go.id', 'g-recaptcha-response' => 'stub'])
            ->assertSessionDoesntHaveErrors('email');
    }
}
