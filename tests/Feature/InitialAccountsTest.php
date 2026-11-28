<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Accounts created by the first users migration: no password written in the
 * code (INITIAL_ACCOUNT_PASSWORD or random), placeholder NIK/phone numbers, and
 * a forced password change at the first login.
 *
 * Each test rebuilds the schema with migrate:fresh because the password is
 * chosen while migrating. The database ends up freshly migrated, the same state
 * RefreshDatabase starts from.
 */
class InitialAccountsTest extends TestCase
{
    private const EMAILS = ['superadmin@pom.go.id', 'admin@pom.go.id', 'peserta@pom.go.id'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function migrateFresh(?string $initialPassword): void
    {
        config(['auth.initial_account_password' => $initialPassword]);
        Artisan::call('migrate:fresh');
    }

    private function initialAccounts()
    {
        return User::whereIn('email', self::EMAILS)->get()->keyBy('email');
    }

    public function test_initial_accounts_get_random_passwords_placeholder_data_and_must_change_the_password()
    {
        $this->migrateFresh(null);

        $accounts = $this->initialAccounts();
        $this->assertCount(3, $accounts);

        foreach ($accounts as $email => $user) {
            $this->assertTrue($user->must_change_password, $email);
            // The password once written in the code was derived from the email;
            // a random password never matches it.
            $this->assertFalse(Hash::check($email, $user->password), $email);
            $this->assertMatchesRegularExpression('/^0{15}[1-3]$/', $user->nik, $email);
            $this->assertMatchesRegularExpression('/^08000000000[1-3]$/', $user->phone_number, $email);
            $this->assertFalse(Hash::check('', $user->password), $email);
        }
    }

    public function test_initial_account_password_from_env_logs_in_and_must_be_changed_first()
    {
        $this->migrateFresh('Sementara#Awal-2026');

        $accounts = $this->initialAccounts();
        foreach ($accounts as $email => $user) {
            $this->assertTrue(Hash::check('Sementara#Awal-2026', $user->password), $email);
            $this->assertTrue($user->must_change_password, $email);
        }

        // The S&K consent page comes first when it is pending; mark it accepted so
        // this test looks at the password change only.
        User::whereIn('email', self::EMAILS)->update(['terms_accepted_at' => now(), 'terms_version' => \App\Services\Privacy\TermsConsent::currentVersion()]);

        $this->post('/login', ['username' => 'superadmin@pom.go.id', 'password' => 'Sementara#Awal-2026'])
            ->assertRedirect('dashboard');

        $this->get('/dashboard')->assertRedirect('profile/password');
    }

    public function test_the_flag_migration_only_touches_the_initial_accounts()
    {
        $this->migrateFresh(null);

        $other = User::factory()->create([
            'role' => 'Admin',
            'status' => 'Aktif',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'must_change_password' => false,
        ]);
        DB::table('users')->whereIn('email', self::EMAILS)->update(['must_change_password' => false]);

        $migration = require database_path('migrations/2026_11_28_000000_force_password_change_for_initial_accounts.php');
        $migration->up();

        foreach ($this->initialAccounts() as $email => $user) {
            $this->assertTrue($user->must_change_password, $email);
        }
        $this->assertFalse($other->fresh()->must_change_password);
        $this->assertSame(1, User::where('must_change_password', false)->count());
    }
}
