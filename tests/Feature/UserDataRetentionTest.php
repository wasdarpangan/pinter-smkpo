<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\LogActivity;
use App\Models\Sharing;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserConsent;
use App\Models\Visitor;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use App\Services\Privacy\PendingRegistrationPurger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\Support\FakeOtpSender;
use Tests\TestCase;

/**
 * Retensi data: data disimpan selama pengguna terdaftar; menghapus akun
 * menghapus data pribadinya; registrasi "Pengajuan" dihapus setelah 30 hari
 * tanpa cron; log kunjungan tidak menyimpan isi request maupun header.
 *
 * Foreign key cascade tidak aktif di SQLite (create_foreign_keys), sehingga
 * yang diuji di sini adalah penghapusan eksplisit oleh UserDataEraser.
 */
class UserDataRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config(['app.env' => 'local', 'services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);
        $this->app->instance(OtpSender::class, new FakeOtpSender());
        Storage::fake();
        // Personal uploads (surat tugas, lampiran tiket, foto profil) go to the private disk.
        Storage::fake('local');
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
        ], $attributes))->fresh();
    }

    private function pending(int $ageInDays, array $attributes = []): User
    {
        $path = 'letter_of_assignment/'.Str::uuid().'.pdf';
        Storage::put($path, '%PDF-1.4');

        $user = $this->user(array_merge(['status' => 'Pengajuan', 'file_letter_assignment' => $path], $attributes));
        // created_at is not mass assignable through the factory timestamps.
        DB::table('users')->where('id', $user->id)->update(['created_at' => now()->subDays($ageInDays)]);

        return $user->fresh();
    }

    private function certificate(User $user, string $number): void
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'lesson_hours' => 4]);

        CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai', 'certificate_number' => $number]);
    }

    private function loggedInAs(User $user)
    {
        return $this->withSession(['id' => $user->id, 'role' => $user->role, 'session_version' => (int) $user->session_version]);
    }

    // ------------------------------------------------------------ hapus user

    public function test_deleting_a_user_anonymises_the_account_and_removes_personal_data_and_files()
    {
        $admin = $this->user(['role' => 'Super Admin']);
        Storage::put('letter_of_assignment/surat.pdf', '%PDF-1.4');
        Storage::put('profile/foto.png', 'png');
        Storage::put('ticket/lampiran.pdf', '%PDF-1.4');
        $user = $this->user(['file_letter_assignment' => 'letter_of_assignment/surat.pdf', 'profile_photo_path' => 'foto.png']);

        Ticket::create(['user_id' => $user->id, 'subject' => 'Bantuan', 'file_support' => 'ticket/lampiran.pdf']);
        $this->certificate($user, '001/2026');
        LogActivity::create(['subject' => 'Login', 'url' => '/', 'method' => 'GET', 'ip' => '127.0.0.1', 'user_id' => $user->id]);
        UserConsent::create(['user_id' => $user->id, 'terms_version' => '1.0', 'accepted_at' => now()]);
        app(OtpService::class)->issue($user, OtpService::PURPOSE_RESET_PASSWORD);

        $original = $user->only(['email', 'nik', 'phone_number']);

        $this->loggedInAs($admin)
            ->post('/management/user/delete', ['id' => getEncryptId($user->id)])
            ->assertOk();

        // The row stays for the audit trail, nothing in it identifies the person.
        $deleted = User::find($user->id);
        $this->assertNotNull($deleted);
        $this->assertSame('Dihapus', $deleted->status);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertSame('Pengguna terhapus', $deleted->name);
        $this->assertSame('deleted-'.$user->id.'@invalid.local', $deleted->email);
        foreach (['nik', 'phone_number', 'address', 'company_name', 'position', 'nip', 'type_detail', 'profile_photo_path', 'file_letter_assignment', 'otp_hash'] as $column) {
            $this->assertNull($deleted->{$column}, $column);
        }
        $this->assertGreaterThan((int) $user->session_version, (int) $deleted->session_version);
        $this->assertSame(0, Ticket::where('user_id', $user->id)->count());
        $this->assertSame(0, CourseUser::where('user_id', $user->id)->count());

        $log = LogActivity::where('user_id', $user->id)->sole();
        $this->assertSame('', $log->ip);
        $this->assertNull($log->agent);
        $consent = UserConsent::where('user_id', $user->id)->sole();
        $this->assertNull($consent->ip);
        $this->assertNull($consent->user_agent);

        // Email, NIK and WhatsApp number are free again.
        foreach ($original as $column => $value) {
            $this->assertSame(0, User::where($column, $value)->count(), $column);
        }
        Storage::assertMissing('letter_of_assignment/surat.pdf');
        Storage::assertMissing('profile/foto.png');
        Storage::assertMissing('ticket/lampiran.pdf');
    }

    public function test_hard_deleting_a_user_keeps_tickets_and_documents_without_the_handler()
    {
        // Hard delete (erase) is only used for registrations that never became
        // active; tickets/documents tied to the account must still survive it.
        $handler = $this->user(['role' => 'Peserta']);
        $participant = $this->user();

        $ticket = Ticket::create(['user_id' => $participant->id, 'admin_id' => $handler->id, 'subject' => 'Bantuan']);
        $document = Sharing::create(['user_id' => $handler->id, 'title' => 'Panduan']);

        app(\App\Services\Privacy\UserDataEraser::class)->erase($handler);

        $this->assertNull(User::find($handler->id));
        $this->assertNull($ticket->fresh()->admin_id);
        $this->assertNull($document->fresh()->user_id);
        $this->assertSame($participant->id, $ticket->fresh()->user_id);
    }

    public static function adminRoles(): array
    {
        return [['Admin'], ['Super Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminRoles')]
    public function test_admin_accounts_cannot_be_deleted_and_keep_their_activity_log(string $role)
    {
        $admin = $this->user(['role' => 'Super Admin']);
        $target = $this->user(['role' => $role]);
        LogActivity::create(['subject' => 'Verifikasi manual', 'url' => '/', 'method' => 'POST', 'ip' => '127.0.0.1', 'user_id' => $target->id]);

        $this->loggedInAs($admin)
            ->post('/management/user/delete', ['id' => getEncryptId($target->id)])
            ->assertForbidden()
            ->assertJson(['message' => 'Akun Admin/Super Admin tidak dapat dihapus, gunakan Non Aktifkan.']);

        $this->assertNotNull(User::find($target->id));
        $this->assertSame(1, LogActivity::where('user_id', $target->id)->count());

        // Deactivating stays possible.
        $this->loggedInAs($admin)->post('/management/user/inactive', ['id' => getEncryptId($target->id)])->assertOk();
        $this->assertSame('Tidak Aktif', $target->fresh()->status);
    }

    public function test_an_admin_cannot_delete_their_own_account()
    {
        $admin = $this->user(['role' => 'Admin']);

        $this->loggedInAs($admin)
            ->post('/management/user/delete', ['id' => getEncryptId($admin->id)])
            ->assertForbidden()
            ->assertJson(['message' => 'Akun sendiri tidak dapat dihapus.']);

        $this->assertNotNull(User::find($admin->id));
    }

    public static function mutatingActions(): array
    {
        return [['delete'], ['inactive'], ['active'], ['verification'], ['loginAss'], ['store'], ['update']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mutatingActions')]
    public function test_user_management_actions_that_change_data_refuse_get(string $action)
    {
        $admin = $this->user(['role' => 'Super Admin']);
        $user = $this->user();

        $this->loggedInAs($admin)
            ->get('/management/user/'.$action.'?id='.urlencode(getEncryptId($user->id)).'&status=Diterima')
            ->assertStatus(405);

        $fresh = $user->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('Aktif', $fresh->status);
        $this->assertSame($admin->id, session('id'));
    }

    public function test_a_deactivated_user_keeps_their_data()
    {
        $admin = $this->user(['role' => 'Super Admin']);
        $user = $this->user();
        $this->certificate($user, '002/2026');

        $this->loggedInAs($admin)
            ->post('/management/user/inactive', ['id' => getEncryptId($user->id)])
            ->assertOk();

        $this->assertSame('Tidak Aktif', $user->fresh()->status);
        $this->assertSame(1, CourseUser::where('user_id', $user->id)->count());
    }

    public function test_cancelling_a_registration_removes_its_data()
    {
        $user = $this->pending(1);
        LogActivity::create(['subject' => 'Daftar', 'url' => '/', 'method' => 'POST', 'ip' => '127.0.0.1', 'user_id' => $user->id]);

        $this->withSession(['tmp_id' => $user->id])->post('/register/delete')->assertRedirect('/register');

        $this->assertNull(User::find($user->id));
        $this->assertSame(0, LogActivity::where('user_id', $user->id)->count());
        Storage::assertMissing($user->file_letter_assignment);
    }

    // ------------------------------------------------ registrasi kedaluwarsa

    public function test_expired_registrations_are_purged_when_someone_opens_the_login_page()
    {
        $expired = $this->pending(31);
        $recent = $this->pending(29);
        $active = $this->user(['status' => 'Aktif']);
        DB::table('users')->where('id', $active->id)->update(['created_at' => now()->subDays(400)]);

        $this->get('/login')->assertOk();

        $this->assertNull(User::find($expired->id));
        Storage::assertMissing($expired->file_letter_assignment);
        $this->assertNotNull(User::find($recent->id));
        Storage::assertExists($recent->file_letter_assignment);
        $this->assertNotNull(User::find($active->id));
    }

    public function test_a_large_backlog_is_purged_in_batches_over_several_triggers()
    {
        $old = now()->subDays(40);
        foreach (range(1, 120) as $i) {
            $user = User::factory()->create(['role' => 'Peserta', 'status' => 'Pengajuan', 'phone_number' => '08'.(1000000000 + $i)]);
            DB::table('users')->where('id', $user->id)->update(['created_at' => $old]);
        }
        $pending = fn () => User::where('status', 'Pengajuan')->count();
        $this->assertSame(120, $pending());

        $this->get('/login');
        $this->assertSame(70, $pending());

        // Backlog left: the next trigger continues the same day.
        $this->get('/login');
        $this->assertSame(20, $pending());

        $this->get('/login');
        $this->assertSame(0, $pending());
    }

    public function test_a_file_that_cannot_be_deleted_is_logged_and_the_account_still_goes()
    {
        $user = $this->user(['file_letter_assignment' => 'letter_of_assignment/surat.pdf']);

        Storage::shouldReceive('exists')->with('letter_of_assignment/surat.pdf')->andReturn(true);
        Storage::shouldReceive('delete')->with('letter_of_assignment/surat.pdf')->andReturn(false);
        \Illuminate\Support\Facades\Log::spy();

        app(\App\Services\Privacy\UserDataEraser::class)->erase($user);

        $this->assertNull(User::find($user->id));
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message, $context) => ($context['path'] ?? null) === 'letter_of_assignment/surat.pdf')
            ->once();
    }

    public function test_old_visit_logs_lose_ip_and_user_agent_but_keep_counting()
    {
        $row = fn ($days) => ['method' => 'GET', 'url' => 'http://localhost/dashboard', 'ip' => '10.0.0.1', 'useragent' => 'Mozilla/5.0', 'created_at' => now()->subDays($days), 'updated_at' => now()->subDays($days)];
        Visitor::insert([$row(31), $row(29)]);

        $this->get('/login');

        $visits = Visitor::orderBy('created_at')->get();
        $this->assertCount(2, $visits);
        $this->assertNull($visits[0]->ip);
        $this->assertNull($visits[0]->useragent);
        $this->assertSame('http://localhost/dashboard', $visits[0]->url);
        $this->assertSame('10.0.0.1', $visits[1]->ip);
        $this->assertSame('Mozilla/5.0', $visits[1]->useragent);
    }

    public function test_the_purge_runs_at_most_once_a_day()
    {
        $this->get('/login');
        $expired = $this->pending(31);

        $this->get('/login');
        $this->get('/register');
        $this->assertNotNull(User::find($expired->id));

        $this->travel(1)->days();
        $this->travel(1)->minutes();
        $this->get('/login');
        $this->assertNull(User::find($expired->id));
    }

    public function test_the_same_person_can_register_again_after_the_registration_expired()
    {
        // The daily purge already ran today, so only the access check can help.
        $this->assertTrue(\Illuminate\Support\Facades\Cache::add(PendingRegistrationPurger::CACHE_KEY, 1, now()->addDay()));
        $old = $this->pending(31, ['email' => 'budi@contoh.id', 'phone_number' => '081234567890', 'nik' => '3201234567890001']);

        $this->post('/register', [
            'email' => 'budi@contoh.id',
            'password' => 'Rahasia#1',
            'password_confirmation' => 'Rahasia#1',
            'name' => 'Budi',
            'nik' => '3201234567890001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Uji No. 1',
            'company_name' => 'PT Uji',
            'file_letter_assignment' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n"),
            'g-recaptcha-response' => 'stub',
            'type' => 'Pelaku Usaha',
            'type_detail' => 'Grosir',
            'position' => 'Staf',
            'terms' => '1',
        ])->assertSessionHasNoErrors()->assertSessionMissing('warning')->assertRedirect('register/confirm_otp');

        $this->assertNull(User::find($old->id));
        $this->assertSame(1, User::where('email', 'budi@contoh.id')->count());
    }

    public function test_an_expired_registration_cannot_be_resumed_from_the_session()
    {
        \Illuminate\Support\Facades\Cache::add(PendingRegistrationPurger::CACHE_KEY, 1, now()->addDay());
        $user = $this->pending(31);

        $this->withSession(['tmp_id' => $user->id])
            ->get('/register/confirm_otp')
            ->assertRedirect('register')
            ->assertSessionHas('warning');

        $this->assertNull(User::find($user->id));
        $this->assertNull(session('tmp_id'));
    }

    public function test_an_expired_registration_cannot_be_resumed_by_logging_in()
    {
        \Illuminate\Support\Facades\Cache::add(PendingRegistrationPurger::CACHE_KEY, 1, now()->addDay());
        $user = $this->pending(31, ['password' => bcrypt('Rahasia#1')]);

        $this->post('/login', ['username' => $user->email, 'password' => 'Rahasia#1'])
            ->assertRedirect('/login')
            ->assertSessionHas('failed');

        $this->assertNull(User::find($user->id));
    }

    public function test_a_recent_registration_can_still_be_resumed()
    {
        $user = $this->pending(29);

        $this->withSession(['tmp_id' => $user->id])->get('/register/confirm_otp')->assertOk();
    }

    // --------------------------------------------------------- log kunjungan

    public function test_visit_logs_do_not_store_passwords_otps_or_session_cookies()
    {
        $user = $this->user(['password' => bcrypt('Lama#1234')]);

        $this->loggedInAs($user)
            ->withHeader('Cookie', 'pinter_session=rahasia-sesi')
            ->post('/profile/update_password', [
                'old_password' => 'Lama#1234',
                'password' => 'Baru#12345',
                'password_confirmation' => 'Baru#12345',
                'otp' => '123456',
            ]);

        $visits = Visitor::all();
        $this->assertGreaterThan(0, $visits->count());
        foreach ($visits as $visit) {
            $this->assertNull($visit->request);
            $this->assertNull($visit->headers);
            // Not linked to the user (see UserDataEraser): nothing identifies them per visit.
            $this->assertNull($visit->visitor_id);
        }
        $this->assertStringNotContainsString('Baru#12345', json_encode($visits->toArray()));
        $this->assertStringNotContainsString('rahasia-sesi', json_encode($visits->toArray()));
    }

    public function test_the_session_cookie_is_http_only()
    {
        $this->assertTrue(config('session.http_only'));
    }
}
