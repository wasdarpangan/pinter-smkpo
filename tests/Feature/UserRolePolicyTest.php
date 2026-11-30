<?php

namespace Tests\Feature;

use App\Models\LogActivity;
use App\Models\User;
use App\Support\UserRolePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Manajemen User: who may manage whom, the admin behind "login sebagai" is
 * logged, and a deleted (anonymised) account cannot come back.
 */
class UserRolePolicyTest extends TestCase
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
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
        ], $attributes))->fresh();
    }

    private function as(User $actor, array $extra = [])
    {
        return $this->withSession(array_merge([
            'id' => $actor->id,
            'name' => $actor->name,
            'role' => $actor->role,
            'session_version' => (int) $actor->session_version,
        ], $extra));
    }

    private function updatePayload(User $target, array $overrides = []): array
    {
        return array_merge([
            'id' => $target->id,
            'email' => $target->email,
            'name' => 'Nama Baru',
            'nik' => $target->nik,
            'phone_number' => $target->phone_number,
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            'role' => $target->role,
        ], $overrides);
    }

    private function storePayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'baru@contoh.id',
            'password' => 'Rahasia#1',
            'name' => 'Pengguna Baru',
            'nik' => '3201234567890009',
            'phone_number' => '081299990000',
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            'type' => 'Pelaku Usaha',
            'role' => 'Peserta',
        ], $overrides);
    }

    // ------------------------------------------------- role dari tabel roles

    public function test_a_role_outside_the_roles_table_is_rejected()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta');

        $this->as($superAdmin)->post('/management/user/store', $this->storePayload(['role' => 'Raja']))
            ->assertSessionHasErrors('role');
        $this->as($superAdmin)->post('/management/user/update', $this->updatePayload($participant, ['role' => 'Raja']))
            ->assertSessionHasErrors('role');

        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    // ------------------------------- Admin hanya mengelola akun Peserta

    public static function adminTargets(): array
    {
        return [['Admin'], ['Super Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminTargets')]
    public function test_an_admin_cannot_manage_admin_or_super_admin_accounts(string $role)
    {
        $admin = $this->user('Admin');
        $target = $this->user($role);

        $this->as($admin)->get('/management/user/edit?id='.$target->id)->assertForbidden();
        $this->as($admin)->post('/management/user/update', $this->updatePayload($target, ['new_password' => 'Diambil#123']))->assertForbidden();
        $this->as($admin)->post('/management/user/inactive', ['id' => getEncryptId($target->id)])->assertForbidden();
        $this->as($admin)->post('/management/user/loginAss', ['id' => getEncryptId($target->id)])->assertForbidden();

        $fresh = $target->fresh();
        $this->assertSame('Aktif', $fresh->status);
        $this->assertSame($target->password, $fresh->password);
        $this->assertSame($target->name, $fresh->name);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminTargets')]
    public function test_a_super_admin_can_manage_admin_accounts(string $role)
    {
        $superAdmin = $this->user('Super Admin');
        $target = $this->user($role);

        $this->as($superAdmin)->get('/management/user/edit?id='.$target->id)->assertOk();
        $this->as($superAdmin)->post('/management/user/update', $this->updatePayload($target, ['role' => 'Peserta']))
            ->assertRedirect('management/user/index');
        $this->assertSame('Peserta', $target->fresh()->role);

        $this->assertTrue(LogActivity::where('subject', 'Mengubah role pengguna '.$target->id.': '.$role.' → Peserta')->exists());
    }

    public function test_an_admin_manages_participants()
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        $this->as($admin)->get('/management/user/edit?id='.$participant->id)->assertOk();
        $this->as($admin)->post('/management/user/update', $this->updatePayload($participant))->assertRedirect('management/user/index');
        $this->assertSame('Nama Baru', $participant->fresh()->name);

        $this->as($admin)->post('/management/user/inactive', ['id' => getEncryptId($participant->id)])->assertOk();
        $this->as($admin)->post('/management/user/active', ['id' => getEncryptId($participant->id)])->assertOk();
        $this->as($admin)->post('/management/user/store', $this->storePayload())->assertRedirect('management/user/index');
        $this->assertSame('Peserta', User::where('email', 'baru@contoh.id')->value('role'));
    }

    public static function privilegedRoles(): array
    {
        return [['Admin'], ['Super Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('privilegedRoles')]
    public function test_an_admin_cannot_grant_admin_roles(string $role)
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        $this->as($admin)->post('/management/user/update', $this->updatePayload($participant, ['role' => $role]))
            ->assertSessionHas('failed', 'Perubahan role tidak diizinkan.');
        $this->as($admin)->post('/management/user/update', $this->updatePayload($admin, ['role' => 'Super Admin']))
            ->assertSessionHas('failed', 'Perubahan role tidak diizinkan.');
        $this->as($admin)->post('/management/user/store', $this->storePayload(['role' => $role]))->assertForbidden();

        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame('Admin', $admin->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    public function test_a_super_admin_can_grant_admin_roles()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta');

        $this->as($superAdmin)->post('/management/user/update', $this->updatePayload($participant, ['role' => 'Admin']))
            ->assertRedirect('management/user/index');
        $this->assertSame('Admin', $participant->fresh()->role);

        $this->as($superAdmin)->post('/management/user/store', $this->storePayload(['role' => 'Super Admin']))
            ->assertRedirect('management/user/index');
        $this->assertSame('Super Admin', User::where('email', 'baru@contoh.id')->value('role'));
    }

    public static function roleSpellingVariants(): array
    {
        return [['admin'], ['ADMIN'], [' Admin '], ['Super Admin '], ['super admin'], ["Admin\u{200B}"]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('roleSpellingVariants')]
    public function test_an_admin_cannot_grant_admin_roles_with_another_spelling(string $role)
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        $this->as($admin)->post('/management/user/update', $this->updatePayload($participant, ['role' => $role]));
        $this->as($admin)->post('/management/user/store', $this->storePayload(['role' => $role]));

        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    public function test_a_stale_super_admin_role_in_the_session_cannot_grant_admin_roles()
    {
        // Demoted to Admin while still logged in: the session still says Super Admin.
        $this->user('Super Admin');
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        $this->as($admin, ['role' => 'Super Admin'])
            ->post('/management/user/update', $this->updatePayload($participant, ['role' => 'Admin']))
            ->assertSessionHas('failed', 'Perubahan role tidak diizinkan.');
        $this->as($admin, ['role' => 'Super Admin'])
            ->post('/management/user/store', $this->storePayload(['role' => 'Super Admin']))
            ->assertForbidden();

        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    public function test_a_get_request_cannot_grant_a_role()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta');

        $this->as($superAdmin)->get('/management/user/update?'.http_build_query($this->updatePayload($participant, ['role' => 'Admin'])));
        $this->as($superAdmin)->get('/management/user/store?'.http_build_query($this->storePayload(['role' => 'Admin'])));

        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    public function test_a_participant_cannot_grant_any_role()
    {
        $participant = $this->user('Peserta');
        $other = $this->user('Peserta');

        $this->as($participant)->post('/management/user/update', $this->updatePayload($other, ['role' => 'Admin']))->assertForbidden();
        $this->as($participant)->post('/management/user/update', $this->updatePayload($participant, ['role' => 'Super Admin']))->assertForbidden();
        $this->as($participant)->post('/management/user/store', $this->storePayload(['role' => 'Admin']))->assertForbidden();

        $this->assertSame('Peserta', $other->fresh()->role);
        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame(0, User::where('email', 'baru@contoh.id')->count());
    }

    public function test_an_admin_logged_in_as_a_participant_cannot_grant_roles()
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');
        $other = $this->user('Peserta');

        $this->as($participant, ['admin_id' => $admin->id, 'impersonation_token' => 'token'])
            ->post('/management/user/update', $this->updatePayload($other, ['role' => 'Admin']))
            ->assertForbidden();

        $this->assertSame('Peserta', $other->fresh()->role);
    }

    public function test_the_user_forms_of_an_admin_offer_only_the_peserta_role()
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        foreach (['/management/user/create', '/management/user/edit?id='.$participant->id] as $url) {
            $html = $this->as($admin)->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('value="Peserta"', $html);
            $this->assertStringNotContainsString('value="Admin"', $html);
            $this->assertStringNotContainsString('value="Super Admin"', $html);
        }
    }

    // ------------------------------- role/status tidak bisa di-mass-assign

    public function test_role_status_and_session_version_are_not_mass_assignable()
    {
        $attributes = ['name' => 'Penyusup', 'role' => 'Super Admin', 'status' => 'Aktif', 'session_version' => 99];

        $made = new User($attributes);
        $filled = (new User)->fill($attributes);

        foreach ([$made, $filled] as $user) {
            $this->assertSame('Penyusup', $user->name);
            $this->assertNull($user->role);
            $this->assertNull($user->status);
            $this->assertNull($user->session_version);
        }

        $participant = $this->user('Peserta');
        $participant->update(['role' => 'Super Admin', 'status' => 'Dihapus']);
        $this->assertSame('Peserta', $participant->fresh()->role);
        $this->assertSame('Aktif', $participant->fresh()->status);
    }

    public function test_a_user_added_by_a_super_admin_keeps_the_assigned_role_and_is_active()
    {
        $superAdmin = $this->user('Super Admin');

        $this->as($superAdmin)->post('/management/user/store', $this->storePayload(['role' => 'Admin']))
            ->assertRedirect('management/user/index');

        $user = User::where('email', 'baru@contoh.id')->sole();
        $this->assertSame('Admin', $user->role);
        $this->assertSame('Aktif', $user->status);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(LogActivity::where('subject', 'Menambah pengguna '.$user->id.' dengan role Admin')->exists());
    }

    // --------------------------------------- role sendiri tidak bisa diubah

    public static function allRoles(): array
    {
        return [['Admin', 'Peserta'], ['Super Admin', 'Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allRoles')]
    public function test_nobody_can_change_their_own_role(string $role, string $newRole)
    {
        $actor = $this->user($role);
        $this->user('Super Admin'); // not the last Super Admin: only the own-role rule applies

        $this->as($actor)->get('/management/user/edit?id='.$actor->id)->assertOk();
        $this->as($actor)->post('/management/user/update', $this->updatePayload($actor, ['role' => $newRole]))
            ->assertSessionHas('failed', 'Perubahan role tidak diizinkan.');
        $this->assertSame($role, $actor->fresh()->role);

        // Other data of the own account can still be edited.
        $this->as($actor)->post('/management/user/update', $this->updatePayload($actor))->assertRedirect('management/user/index');
        $this->assertSame('Nama Baru', $actor->fresh()->name);
    }

    public function test_nobody_can_deactivate_their_own_account()
    {
        $superAdmin = $this->user('Super Admin');
        $this->user('Super Admin');

        $this->as($superAdmin)->post('/management/user/inactive', ['id' => getEncryptId($superAdmin->id)])->assertForbidden();
        $this->assertSame('Aktif', $superAdmin->fresh()->status);
    }

    // ------------------------------------------ Super Admin aktif terakhir

    public function test_the_last_active_super_admin_cannot_be_demoted_or_deactivated()
    {
        // The users migration seeds a development Super Admin; take it out of the count.
        User::where('role', 'Super Admin')->update(['status' => 'Tidak Aktif', 'deleted_at' => now()]);
        $last = $this->user('Super Admin');
        $inactive = $this->user('Super Admin', ['status' => 'Tidak Aktif', 'deleted_at' => now()]);
        // Actor id that is not the target: the last-Super-Admin rule must hold on its own, not only through the own-role rule.
        $actorId = (string) \Illuminate\Support\Str::uuid();

        $this->assertTrue(UserRolePolicy::isLastActiveSuperAdmin($last));
        $this->assertFalse(UserRolePolicy::canChangeRole('Super Admin', $actorId, $last, 'Admin'));
        $this->assertFalse(UserRolePolicy::canDeactivate('Super Admin', $actorId, $last));
        $this->assertFalse(UserRolePolicy::isLastActiveSuperAdmin($inactive));

        $second = $this->user('Super Admin');
        $this->assertFalse(UserRolePolicy::isLastActiveSuperAdmin($last));
        $this->assertTrue(UserRolePolicy::canDeactivate('Super Admin', $second->id, $last));
    }

    // ------------------------------------- login sebagai dan log admin pelaku

    public function test_login_as_is_only_allowed_for_participants_and_logs_the_admin()
    {
        $admin = $this->user('Admin');
        $participant = $this->user('Peserta');

        $this->as($admin)->post('/management/user/loginAss', ['id' => getEncryptId($participant->id)])->assertOk();
        $this->assertSame($participant->id, session('id'));
        $this->assertSame($admin->id, session('admin_id'));

        // An action while impersonating is logged on the participant, with the admin as actor.
        $this->post('/logout');
        $log = LogActivity::where('subject', 'Logout Aplikasi')->sole();
        $this->assertSame($participant->id, $log->user_id);
        $this->assertSame($admin->id, $log->admin_id);

        $start = LogActivity::where('subject', 'Mulai login sebagai pengguna '.$participant->id.' (Peserta)')->sole();
        $this->assertSame($admin->id, $start->user_id);
    }

    public function test_logs_outside_login_as_have_no_admin_and_no_query_string()
    {
        $participant = $this->user('Peserta');

        $this->as($participant)->post('/logout?nik=3201234567890001');

        $log = LogActivity::where('subject', 'Logout Aplikasi')->sole();
        $this->assertNull($log->admin_id);
        $this->assertStringNotContainsString('3201234567890001', $log->url);
    }

    // ------------------------------------------------------- detail pengguna

    #[\PHPUnit\Framework\Attributes\DataProvider('adminTargets')]
    public function test_an_admin_cannot_view_details_of_admin_accounts(string $role)
    {
        $admin = $this->user('Admin');
        $target = $this->user($role);
        $participant = $this->user('Peserta');

        $this->as($admin)->get('/management/user/detail?id='.$target->id)->assertForbidden();
        $this->as($admin)->get('/management/user/detail?id='.$participant->id)->assertOk();
        $this->as($admin)->get('/management/user/detail?id='.$admin->id)->assertOk();
        $this->as($this->user('Super Admin'))->get('/management/user/detail?id='.$target->id)->assertOk();
    }

    // ------------------------------------------------- Hapus + Anonimkan

    public function test_a_deleted_account_cannot_log_in_or_be_reactivated()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta', ['password' => bcrypt('Rahasia#1')]);
        $email = $participant->email;

        $this->as($superAdmin)->post('/management/user/delete', ['id' => getEncryptId($participant->id)])->assertOk();

        $this->as($superAdmin)->post('/management/user/active', ['id' => getEncryptId($participant->id)])
            ->assertForbidden()
            ->assertJson(['message' => 'Akun yang sudah dihapus tidak dapat diaktifkan kembali.']);
        $this->as($superAdmin)->get('/management/user/edit?id='.$participant->id)->assertForbidden();
        $this->as($superAdmin)->post('/management/user/loginAss', ['id' => getEncryptId($participant->id)])->assertForbidden();
        $this->assertSame('Dihapus', $participant->fresh()->status);

        $this->flushSession();
        $this->post('/login', ['username' => $email, 'password' => 'Rahasia#1'])->assertSessionHas('failed');
        $this->assertNull(session('id'));
    }

    public function test_deleting_replaces_the_name_in_legacy_admin_log_subjects()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta', ['name' => 'Budi Santoso']);
        $log = fn ($subject) => LogActivity::create(['subject' => $subject, 'url' => '/', 'method' => 'POST', 'ip' => '127.0.0.1', 'user_id' => $superAdmin->id]);
        $legacy = [
            'Menambah data pengguna ',
            'Mengubah data pengguna ',
            'Melakukan manual verifikasi diterima user >> ',
            'Melakukan manual verifikasi ditolak user >> ',
            'Melakukan by pass login User >> ',
        ];
        foreach ($legacy as $prefix) {
            $log($prefix.'Budi Santoso');
        }
        $similar = $log('Mengubah data pengguna Budi Santoso Jr');
        $other = $log('Catatan tentang Budi Santoso');

        $this->as($superAdmin)->post('/management/user/delete', ['id' => getEncryptId($participant->id)])->assertOk();

        foreach ($legacy as $prefix) {
            $this->assertTrue(LogActivity::where('subject', $prefix.$participant->id)->exists(), $prefix);
        }
        $this->assertSame(0, LogActivity::whereIn('subject', array_map(fn ($p) => $p.'Budi Santoso', $legacy))->count());
        // Only exact "<prefix><name>" subjects change.
        $this->assertSame('Mengubah data pengguna Budi Santoso Jr', $similar->fresh()->subject);
        $this->assertSame('Catatan tentang Budi Santoso', $other->fresh()->subject);
    }

    public function test_a_shared_name_in_legacy_logs_is_masked_instead_of_attributed()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta', ['name' => 'Siti']);
        $this->user('Peserta', ['name' => 'Siti']);
        $entry = LogActivity::create(['subject' => 'Mengubah data pengguna Siti', 'url' => '/', 'method' => 'POST', 'ip' => '127.0.0.1', 'user_id' => $superAdmin->id]);

        $this->as($superAdmin)->post('/management/user/delete', ['id' => getEncryptId($participant->id)])->assertOk();

        $this->assertSame('Mengubah data pengguna [nama dihapus]', $entry->fresh()->subject);
    }

    public function test_deleted_accounts_are_hidden_from_the_user_list_unless_filtered()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta');
        $this->as($superAdmin)->post('/management/user/delete', ['id' => getEncryptId($participant->id)])->assertOk();

        $statements = [];
        \Illuminate\Support\Facades\DB::connection()->beforeExecuting(function ($query, $bindings) use (&$statements) {
            $statements[] = [$query, $bindings];
        });

        $this->as($superAdmin)->get('/management/user/index');
        $this->assertTrue(collect($statements)->contains(fn ($s) => str_contains($s[0], 'status<>?') && in_array('Dihapus', $s[1], true)));
    }

    public function test_an_active_session_of_a_deleted_account_ends()
    {
        $superAdmin = $this->user('Super Admin');
        $participant = $this->user('Peserta');
        $session = $this->as($participant);

        app(\App\Services\Privacy\UserDataEraser::class)->anonymize($participant);

        $session->get('/profile/index')->assertRedirect('/login');
        $this->assertNull(session('id'));
        $this->assertNotNull($superAdmin);
    }
}
