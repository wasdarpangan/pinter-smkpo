<?php

namespace Tests\Feature;

use App\Models\Apps;
use App\Models\LogActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Hak akses Admin vs Super Admin: Pengaturan App/Whatsapp khusus Super Admin
 * (menu dan URL langsung), dan akun Super Admin hanya terlihat oleh sesama Super Admin.
 */
class AdminPrivilegeTest extends TestCase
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

    private function as(User $actor)
    {
        return $this->withSession([
            'id' => $actor->id,
            'name' => $actor->name,
            'role' => $actor->role,
            'session_version' => (int) $actor->session_version,
        ]);
    }

    // ------------------------------------- Pengaturan App/Whatsapp: Super Admin

    public static function settingPages(): array
    {
        return [['setting/app/index'], ['setting/watzap/index'], ['setting/watzap/info'], ['setting/siasn/index']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('settingPages')]
    public function test_an_admin_cannot_open_the_settings(string $url)
    {
        $this->as($this->user('Admin'))->get('/'.$url)->assertForbidden();
        $this->as($this->user('Peserta'))->get('/'.$url)->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('settingPages')]
    public function test_a_super_admin_can_open_the_settings(string $url)
    {
        $this->as($this->user('Super Admin'))->get('/'.$url)->assertOk();
    }

    public function test_an_admin_cannot_change_the_settings_with_a_direct_request()
    {
        $admin = $this->user('Admin');
        $apps = Apps::first();

        $this->as($admin)->post('/setting/watzap/update', [
            'id' => $apps->id,
            'api_key_watzap' => 'key-dari-admin',
            'number_key_watzap' => 'number-dari-admin',
        ])->assertForbidden();
        $this->as($admin)->post('/setting/app/update', [
            'id' => $apps->id,
            'name' => 'Diubah Admin',
            'host_mail' => 'smtp.admin.test',
        ])->assertForbidden();

        $fresh = Apps::first();
        $this->assertNull($fresh->api_key_watzap);
        $this->assertNull($fresh->number_key_watzap);
        $this->assertSame($apps->name, $fresh->name);
        $this->assertNull($fresh->host_mail);
    }

    public function test_an_admin_cannot_clear_the_credentials_with_a_direct_request()
    {
        Apps::first()->forceFill(['host_mail' => 'smtp.db.test', 'api_key_watzap' => 'key-db', 'number_key_watzap' => 'number-db'])->save();

        foreach (['Admin', 'Peserta'] as $role) {
            $user = $this->user($role);
            $this->as($user)->post('/setting/app/clear_credentials', ['current_password' => 'password'])->assertForbidden();
            $this->as($user)->post('/setting/watzap/clear_credentials', ['current_password' => 'password'])->assertForbidden();
        }

        $fresh = Apps::first();
        $this->assertSame('smtp.db.test', $fresh->host_mail);
        $this->assertSame('key-db', $fresh->api_key_watzap);
    }

    public function test_the_settings_menu_is_shown_to_super_admin_only()
    {
        $this->as($this->user('Admin'))->get('/management/user/index')
            ->assertOk()
            ->assertDontSee(url('setting/app/index'))
            ->assertDontSee(url('setting/watzap/index'))
            ->assertSee(url('logs/index'));

        $this->as($this->user('Super Admin'))->get('/management/user/index')
            ->assertOk()
            ->assertSee(url('setting/app/index'))
            ->assertSee(url('setting/watzap/index'));
    }

    // ------------------------------- Akun Super Admin di Manajemen User

    public function test_a_super_admin_sees_other_super_admins_in_the_user_list()
    {
        $actor = $this->user('Super Admin');
        $other = $this->user('Super Admin', ['email' => 'sa.kedua@contoh.id']);

        $this->as($actor)->get('/management/user/index')->assertOk()->assertSee('sa.kedua@contoh.id');
        $this->as($actor)->get('/management/user/index?role=Super+Admin')->assertOk()
            ->assertSee('sa.kedua@contoh.id')
            ->assertSee('<option value="Super Admin" selected="selected">', false);

        // and can deactivate the other Super Admin from the list
        $this->as($actor)->post('/management/user/inactive', ['id' => getEncryptId($other->id)])->assertOk();
        $this->assertSame('Tidak Aktif', $other->fresh()->status);
    }

    public function test_an_admin_never_sees_super_admin_accounts()
    {
        $admin = $this->user('Admin');
        $this->user('Super Admin', ['email' => 'sa.rahasia@contoh.id']);

        $this->as($admin)->get('/management/user/index')->assertOk()->assertDontSee('sa.rahasia@contoh.id');
        $this->as($admin)->get('/management/user/index?role=Super+Admin')->assertOk()
            ->assertDontSee('sa.rahasia@contoh.id')
            ->assertDontSee('<option value="Super Admin"', false);
    }

    public function test_the_user_export_includes_super_admins_for_super_admin_only()
    {
        $this->user('Super Admin', ['email' => 'sa.ekspor@contoh.id']);

        $this->assertSame(true, $this->exportedEmails($this->user('Super Admin'))->contains('sa.ekspor@contoh.id'));
    }

    public function test_the_user_export_excludes_super_admins_for_admin()
    {
        $this->user('Super Admin', ['email' => 'sa.ekspor@contoh.id']);

        $this->assertSame(false, $this->exportedEmails($this->user('Admin'))->contains('sa.ekspor@contoh.id'));
    }

    // ------------------------------------------------- Log Aktivitas

    /** One log row per kind of actor; subjects are unique so the list can be checked by text. */
    private function seedLogs(): array
    {
        $users = [
            'superAdmin' => $this->user('Super Admin', ['name' => 'Sinta Superadmin']),
            'admin' => $this->user('Admin', ['name' => 'Andi Admin']),
            'otherAdmin' => $this->user('Admin', ['name' => 'Bayu Admin']),
            'participant' => $this->user('Peserta', ['name' => 'Putri Peserta']),
        ];
        $base = ['url' => 'http://localhost/x', 'method' => 'GET', 'ip' => '127.0.0.1'];
        LogActivity::forceCreate($base + ['subject' => 'Aksi-superadmin', 'user_id' => $users['superAdmin']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-admin-sendiri', 'user_id' => $users['admin']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-admin-lain', 'user_id' => $users['otherAdmin']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-peserta', 'user_id' => $users['participant']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-superadmin-sebagai-peserta', 'user_id' => $users['participant']->id, 'admin_id' => $users['superAdmin']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-admin-sebagai-peserta', 'user_id' => $users['participant']->id, 'admin_id' => $users['otherAdmin']->id]);
        LogActivity::forceCreate($base + ['subject' => 'Aksi-tanpa-akun', 'user_id' => null]);

        return $users;
    }

    public function test_an_admin_does_not_see_super_admin_activity_in_the_log()
    {
        $users = $this->seedLogs();

        $this->as($users['admin'])->get('/logs/index?limit=50')->assertOk()
            ->assertDontSee('Aksi-superadmin')
            ->assertSee('Aksi-admin-sendiri')
            ->assertSee('Aksi-admin-lain')
            ->assertSee('Aksi-peserta')
            ->assertSee('Aksi-admin-sebagai-peserta')
            ->assertSee('Aksi-tanpa-akun');
    }

    public function test_a_super_admin_sees_all_activity_in_the_log()
    {
        $users = $this->seedLogs();

        $response = $this->as($users['superAdmin'])->get('/logs/index?limit=50')->assertOk();
        foreach (['Aksi-superadmin', 'Aksi-superadmin-sebagai-peserta', 'Aksi-admin-sendiri', 'Aksi-admin-lain', 'Aksi-peserta', 'Aksi-admin-sebagai-peserta', 'Aksi-tanpa-akun'] as $subject) {
            $response->assertSee($subject);
        }
    }

    public function test_an_admin_cannot_find_super_admin_activity_by_name()
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('ilike only exists on PostgreSQL.');
        }
        $users = $this->seedLogs();

        $this->as($users['admin'])->get('/logs/index?limit=50&name=Sinta')->assertOk()
            ->assertDontSee('Aksi-superadmin');
        $this->as($users['superAdmin'])->get('/logs/index?limit=50&name=Sinta')->assertOk()
            ->assertSee('Aksi-superadmin')
            ->assertSee('Aksi-superadmin-sebagai-peserta');
    }

    private function exportedEmails(User $actor)
    {
        $emails = null;
        Excel::fake();
        Excel::matchByRegex();

        $this->as($actor)->get('/management/user/export')->assertOk();
        Excel::assertDownloaded('/^Data User Pengguna - \d{14}\.xlsx$/', function ($export) use (&$emails) {
            $emails = collect($export->items)->pluck('email');

            return true;
        });

        return $emails;
    }
}
