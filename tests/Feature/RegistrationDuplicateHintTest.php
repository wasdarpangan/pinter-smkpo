<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Registering again with data of an unfinished registration (status
 * Pengajuan) is refused as a duplicate, with a hint to log in and resume.
 */
class RegistrationDuplicateHintTest extends TestCase
{
    use RefreshDatabase;

    private const HINT = 'Sudah pernah mendaftar tetapi belum selesai?';

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', fn () => true);
        config(['app.env' => 'local']);
    }

    private function existing(string $status): User
    {
        return User::factory()->create([
            'status' => $status,
            'role' => 'Peserta',
            'type' => 'Pelaku Usaha',
            'email' => 'budi@contoh.id',
            'phone_number' => '081234567890',
            'nik' => '3201234567890001',
        ]);
    }

    private function register(array $data)
    {
        return $this->post('/register', array_merge([
            'g-recaptcha-response' => 'stub',
            'email' => 'baru@contoh.id',
            'phone_number' => '089999999999',
            'nik' => '3209999999999999',
        ], $data));
    }

    public static function duplicateFields(): array
    {
        return [
            'email' => [['email' => 'budi@contoh.id'], 'email'],
            'whatsapp number' => [['phone_number' => '081234567890'], 'phone_number'],
            'nik' => [['nik' => '3201234567890001'], 'nik'],
        ];
    }

    #[DataProvider('duplicateFields')]
    public function test_duplicate_of_an_unfinished_registration_shows_how_to_resume(array $data, string $field)
    {
        $this->existing('Pengajuan');

        $this->register($data)
            ->assertSessionHasErrors($field)
            ->assertSessionHas('warning', fn ($message) => str_contains($message, self::HINT));
    }

    public function test_duplicate_of_an_active_account_has_no_resume_hint()
    {
        $this->existing('Aktif');

        $this->register(['email' => 'budi@contoh.id'])
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('warning');
    }

    public function test_new_data_has_no_resume_hint()
    {
        $this->existing('Pengajuan');

        $this->register([])->assertSessionMissing('warning');
    }

    public function test_hint_is_shown_on_the_registration_page()
    {
        $this->existing('Pengajuan');

        $this->from('/register')->register(['email' => 'budi@contoh.id'])->assertRedirect('/register');

        $this->get('/register')
            ->assertOk()
            ->assertSee(self::HINT)
            ->assertSee(url('login'), false);
    }

    public function test_array_input_is_rejected_by_validation_not_an_error()
    {
        $this->existing('Pengajuan');

        $this->register(['email' => ['budi@contoh.id'], 'phone_number' => ['081234567890'], 'nik' => ['3201234567890001']])
            ->assertStatus(302)
            ->assertSessionHasErrors(['email', 'phone_number', 'nik'])
            ->assertSessionMissing('warning');
    }
}
