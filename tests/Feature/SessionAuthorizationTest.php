<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AuthSession re-reads the account on every request: role changes apply
 * immediately and deactivated or deleted accounts lose their session. An admin
 * "logged in as" a user keeps working even when that user is not active.
 */
class SessionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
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
        // The session as it was written at login.
        return $this->withSession(array_merge([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ], $extra));
    }

    public function test_a_demoted_admin_loses_admin_access_on_the_next_request()
    {
        $admin = $this->user('Super Admin');
        $session = $this->loggedInAs($admin);

        $admin->forceFill(['role' => 'Peserta'])->save();

        $session->get('/management/user/index')->assertForbidden();
        $this->assertSame('Peserta', session('role'));
    }

    public function test_a_promoted_user_gets_admin_access_on_the_next_request()
    {
        $user = $this->user('Peserta');
        $session = $this->loggedInAs($user);

        $user->forceFill(['role' => 'Admin'])->save();

        $session->get('/management/user/index')->assertOk();
    }

    public function test_a_deactivated_account_is_logged_out()
    {
        $user = $this->user('Peserta');
        $session = $this->loggedInAs($user);

        $user->forceFill(['status' => 'Tidak Aktif'])->save();

        $session->get('/profile/index')
            ->assertRedirect('/login')
            ->assertSessionHas('failed', 'Akun Anda sudah tidak aktif. Silakan hubungi administrator.');
        $this->assertFalse(session()->has('id'));
    }

    public function test_a_deleted_account_is_logged_out()
    {
        $user = $this->user('Admin');
        $session = $this->loggedInAs($user);

        $user->forceFill(['deleted_at' => now()])->save();

        $session->get('/management/user/index')->assertRedirect('/login');
        $this->assertFalse(session()->has('id'));
    }

    public function test_an_admin_logged_in_as_a_pending_user_keeps_the_session()
    {
        $admin = $this->user('Super Admin');
        $pending = $this->user('Peserta', ['status' => 'Pengajuan']);

        $this->loggedInAs($pending, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)])
            ->get('/profile/index')
            ->assertOk();

        // The impersonated account's real role applies.
        $this->assertSame('Peserta', session('role'));
    }

    public static function adminChanges(): array
    {
        return [
            'admin deactivated' => [['status' => 'Tidak Aktif']],
            'admin demoted' => [['role' => 'Peserta']],
            'admin deleted' => [['deleted_at' => '2026-10-25 12:00:00']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminChanges')]
    public function test_logging_in_as_a_user_ends_when_the_admin_is_no_longer_an_active_admin(array $change)
    {
        $admin = $this->user('Super Admin');
        $user = $this->user('Peserta');
        $session = $this->loggedInAs($user, ['admin_id' => $admin->id, 'impersonation_token' => str_repeat('a', 64)]);

        $admin->forceFill($change)->save();

        $session->get('/profile/index')
            ->assertRedirect('/login')
            ->assertSessionHas('failed', 'Akun admin tidak aktif. Silakan login kembali.');
        $this->assertFalse(session()->has('id'));
    }
}
