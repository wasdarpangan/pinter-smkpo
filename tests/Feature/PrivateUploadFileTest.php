<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Otp\OtpSender;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\Support\FakeOtpSender;
use Tests\TestCase;

/**
 * Personal uploads on the private disk (Services/Upload/PrivateUploadFile):
 * surat tugas registrasi, lampiran tiket, foto profil, and spesimen tanda tangan
 * sertifikat. New uploads go to the private disk, files are only served by
 * authenticated routes with server-side authorisation (or read by the server
 * for the certificate PDF), files not yet moved are read from the public disk,
 * uploads:make-private moves them, and Hapus + Anonimkan deletes both locations.
 */
class PrivateUploadFileTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });
        config(['app.env' => 'local', 'upload.server_limit_mb' => 64, 'services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '-1']);
        $this->app->instance(OtpSender::class, new FakeOtpSender());
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role = 'Peserta', array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
        ], $attributes))->fresh();
    }

    private function as(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function png(): string
    {
        return file_get_contents(public_path('img/logo.png'));
    }

    private function jpeg(): string
    {
        return file_get_contents(public_path('img/certificate-bg-1.jpg'));
    }

    private function realUpload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    private function ticketOf(User $owner, string $path = 'ticket/fs/lampiran.pdf', string $disk = 'local'): Ticket
    {
        Storage::disk($disk)->put($path, self::PDF);

        return Ticket::create(['user_id' => $owner->id, 'code' => strtoupper(substr(md5($path.$owner->id), 0, 8)), 'subject' => 'Bantuan', 'description' => 'Tolong', 'file_support' => $path, 'status' => 'OPEN']);
    }

    // ------------------------------------------------------------ upload baru ke disk private

    public function test_a_new_ticket_attachment_is_stored_privately()
    {
        $owner = $this->user();

        $this->as($owner)->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => UploadedFile::fake()->createWithContent('lampiran.pdf', self::PDF),
        ])->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));

        $path = Ticket::where('user_id', $owner->id)->value('file_support');
        $this->assertStringStartsWith('ticket/fs/', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_replacing_a_ticket_attachment_stores_privately_and_removes_the_old_file()
    {
        $owner = $this->user();
        $ticket = $this->ticketOf($owner, 'ticket/fs/lama.pdf', 'public');

        $this->as($owner)->post('/ticket/update', [
            'id' => $ticket->id,
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => UploadedFile::fake()->createWithContent('baru.pdf', self::PDF),
        ])->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));

        $path = $ticket->fresh()->file_support;
        $this->assertNotSame('ticket/fs/lama.pdf', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing('ticket/fs/lama.pdf');
    }

    public function test_a_new_letter_of_assignment_is_stored_privately()
    {
        $this->post('/register', [
            'email' => 'calon@example.test',
            'password' => 'Rahasia#1',
            'password_confirmation' => 'Rahasia#1',
            'name' => 'Calon Peserta',
            'nik' => '1234567890123456',
            'phone_number' => '081234567890',
            'address' => 'Jl. Uji No. 1',
            'company_name' => 'PT Uji',
            'file_letter_assignment' => UploadedFile::fake()->createWithContent('surat.pdf', self::PDF),
            'g-recaptcha-response' => 'stub',
            'type' => 'Pelaku Usaha',
            'type_detail' => 'Grosir',
            'position' => 'Staf',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        $path = User::where('email', 'calon@example.test')->value('file_letter_assignment');
        $this->assertStringStartsWith('letter_of_assignment/', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_a_new_profile_photo_is_stored_privately_and_the_old_one_is_removed()
    {
        Storage::disk('public')->put('profile/lama.png', $this->png());
        $user = $this->user('Peserta', ['profile_photo_path' => 'lama.png', 'address' => 'Jl. Uji', 'company_name' => 'PT Uji', 'position' => 'Staf']);

        $this->as($user)->post('/profile/update', [
            'name' => $user->name,
            'email' => $user->email,
            'nik' => $user->nik,
            'phone_number' => $user->phone_number,
            'address' => 'Jl. Uji',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            // A real UploadedFile: the fake one holds a stream that the visit log (HomeController) cannot encode.
            'profile_photo_path' => $this->realUpload('foto.png', $this->png()),
        ])->assertSessionHasNoErrors()->assertRedirect('profile/index');

        $filename = $user->fresh()->profile_photo_path;
        $this->assertNotSame('lama.png', $filename);
        Storage::disk('local')->assertExists('profile/'.$filename);
        Storage::disk('public')->assertMissing('profile/'.$filename);
        Storage::disk('public')->assertMissing('profile/lama.png');
        $this->assertSame(route('file.profile_photo', ['filename' => $filename]), getProfilePhotoPath($user->fresh()));
    }

    public function test_a_new_signature_specimen_is_stored_privately_and_the_old_one_is_removed()
    {
        $admin = $this->user('Admin');
        Storage::disk('public')->put('course/certificate/bg.png', $this->png());
        Storage::disk('public')->put('course/certificate/lama-sign-.png', $this->png());
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'lesson_hours' => 4, 'certificate_bg' => 'course/certificate/bg.png', 'certificate_sign' => 'course/certificate/lama-sign-.png']);

        $this->as($admin)->post('/master/course/certificate_update', [
            'id' => $course->id,
            'certificate_sign' => UploadedFile::fake()->createWithContent('ttd.png', $this->png()),
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ])->assertSessionHasNoErrors();

        $path = $course->fresh()->certificate_sign;
        $this->assertStringStartsWith('course/certificate/'.$course->id.'-sign-', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing('course/certificate/lama-sign-.png');
        // The background stays public.
        Storage::disk('public')->assertExists('course/certificate/bg.png');
    }

    public function test_upload_validation_still_uses_the_upload_limits()
    {
        $this->as($this->user())->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => UploadedFile::fake()->createWithContent('foto.heic', "\x00\x00\x00\x18ftypheic"),
        ])->assertSessionHasErrors(['file_support' => 'Format file .heic tidak didukung. Format yang diizinkan: jpg, jpeg, png, pdf.']);

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ------------------------------------------------------------ lampiran tiket

    public function test_ticket_attachment_requires_login()
    {
        $ticket = $this->ticketOf($this->user());

        $this->get(route('file.ticket', ['ticket' => $ticket->id]))->assertRedirect('login');
    }

    public function test_ticket_attachment_is_refused_to_another_participant()
    {
        $ticket = $this->ticketOf($this->user());

        $this->as($this->user())->get(route('file.ticket', ['ticket' => $ticket->id]))->assertForbidden();
    }

    public function test_ticket_attachment_is_served_to_its_creator_and_to_administrators()
    {
        $owner = $this->user();
        $ticket = $this->ticketOf($owner);

        foreach ([$owner, $this->user('Admin'), $this->user('Super Admin')] as $viewer) {
            $response = $this->as($viewer)->get(route('file.ticket', ['ticket' => $ticket->id]));
            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        }
    }

    public function test_ticket_attachment_not_yet_moved_is_read_from_the_public_disk()
    {
        $owner = $this->user();
        $ticket = $this->ticketOf($owner, 'ticket/fs/lama.pdf', 'public');

        $this->as($owner)->get(route('file.ticket', ['ticket' => $ticket->id]))->assertOk();
    }

    public function test_deleted_or_unknown_tickets_and_missing_files_are_not_found()
    {
        $owner = $this->user();
        $deleted = $this->ticketOf($owner, 'ticket/fs/a.pdf');
        $deleted->forceFill(['deleted_at' => now()])->save();
        $missing = $this->ticketOf($owner, 'ticket/fs/b.pdf');
        Storage::disk('local')->delete('ticket/fs/b.pdf');

        $this->as($owner)->get(route('file.ticket', ['ticket' => $deleted->id]))->assertNotFound();
        $this->as($owner)->get(route('file.ticket', ['ticket' => $missing->id]))->assertNotFound();
        $this->as($owner)->get('/files/ticket/bukan-uuid')->assertNotFound();
    }

    public function test_a_ticket_path_outside_its_folder_is_never_served()
    {
        $owner = $this->user();
        Storage::disk('local')->put('course/content/materi.pdf', self::PDF);
        $ticket = Ticket::create(['user_id' => $owner->id, 'code' => 'ABCDEF12', 'subject' => 'x', 'description' => 'x', 'file_support' => 'ticket/fs/../../course/content/materi.pdf', 'status' => 'OPEN']);

        $this->as($owner)->get(route('file.ticket', ['ticket' => $ticket->id]))->assertNotFound();
    }

    public function test_ticket_pages_link_the_protected_route()
    {
        $owner = $this->user();
        $ticket = $this->ticketOf($owner);
        $url = route('file.ticket', ['ticket' => $ticket->id]);

        $this->as($owner)->get('/ticket/index')->assertOk()->assertSee($url, false)->assertDontSee('storage/ticket/fs', false);
        $this->as($this->user('Admin'))->get('/ticket/list')->assertOk()->assertSee($url, false);
        $this->as($this->user('Admin'))->get('/ticket/edit_status?id='.$ticket->id)->assertOk()->assertSee($url, false);
    }

    // ------------------------------------------------------------ surat tugas

    public function test_letter_of_assignment_requires_login()
    {
        Storage::disk('local')->put('letter_of_assignment/surat.pdf', self::PDF);
        $user = $this->user('Peserta', ['file_letter_assignment' => 'letter_of_assignment/surat.pdf']);

        $this->get(route('file.letter', ['user' => $user->id]))->assertRedirect('login');
    }

    public function test_letter_of_assignment_is_only_for_administrators_following_the_role_policy()
    {
        Storage::disk('local')->put('letter_of_assignment/surat.pdf', self::PDF);
        Storage::disk('local')->put('letter_of_assignment/admin.pdf', self::PDF);
        $participant = $this->user('Peserta', ['file_letter_assignment' => 'letter_of_assignment/surat.pdf']);
        $otherAdmin = $this->user('Admin', ['file_letter_assignment' => 'letter_of_assignment/admin.pdf']);

        // The participant themself and other participants.
        $this->as($participant)->get(route('file.letter', ['user' => $participant->id]))->assertForbidden();
        $this->as($this->user())->get(route('file.letter', ['user' => $participant->id]))->assertForbidden();

        // Admin: participants only (UserRolePolicy); Super Admin: every account.
        $admin = $this->user('Admin');
        $this->as($admin)->get(route('file.letter', ['user' => $participant->id]))->assertOk();
        $this->as($admin)->get(route('file.letter', ['user' => $otherAdmin->id]))->assertForbidden();
        $superAdmin = $this->user('Super Admin');
        $this->as($superAdmin)->get(route('file.letter', ['user' => $participant->id]))->assertOk();
        $this->as($superAdmin)->get(route('file.letter', ['user' => $otherAdmin->id]))->assertOk();
    }

    public function test_letter_of_assignment_not_yet_moved_is_read_from_the_public_disk()
    {
        Storage::disk('public')->put('letter_of_assignment/lama.pdf', self::PDF);
        $participant = $this->user('Peserta', ['file_letter_assignment' => 'letter_of_assignment/lama.pdf']);

        $this->as($this->user('Admin'))->get(route('file.letter', ['user' => $participant->id]))->assertOk();
    }

    public function test_user_pages_link_the_protected_letter_route()
    {
        Storage::disk('local')->put('letter_of_assignment/surat.pdf', self::PDF);
        $participant = $this->user('Peserta', ['file_letter_assignment' => 'letter_of_assignment/surat.pdf']);
        $url = route('file.letter', ['user' => $participant->id]);
        $admin = $this->user('Admin');

        $this->as($admin)->get('/management/user/detail?id='.$participant->id)->assertOk()->assertSee($url, false)->assertDontSee('storage/letter_of_assignment', false);
        $this->as($admin)->get('/management/user/form_verification?id='.$participant->id)->assertOk()->assertSee($url, false);
    }

    // ------------------------------------------------------------ foto profil

    public function test_profile_photo_requires_login()
    {
        Storage::disk('local')->put('profile/foto.png', $this->png());
        $this->user('Peserta', ['profile_photo_path' => 'foto.png']);

        $this->get(route('file.profile_photo', ['filename' => 'foto.png']))->assertRedirect('login');
    }

    public function test_profile_photo_is_shown_to_logged_in_users_as_before()
    {
        Storage::disk('local')->put('profile/foto.png', $this->png());
        Storage::disk('public')->put('profile/lama.png', $this->png());
        $owner = $this->user('Peserta', ['profile_photo_path' => 'foto.png']);
        $this->user('Peserta', ['profile_photo_path' => 'lama.png']);

        // Photos of other users appear on the dashboards and course pages.
        $response = $this->as($this->user())->get(route('file.profile_photo', ['filename' => 'foto.png']));
        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        // Not yet moved: read from the public disk.
        $this->as($owner)->get(route('file.profile_photo', ['filename' => 'lama.png']))->assertOk();
    }

    public function test_profile_photo_of_no_account_or_outside_the_folder_is_not_found()
    {
        Storage::disk('local')->put('profile/yatim.png', $this->png());
        Storage::disk('local')->put('letter_of_assignment/surat.pdf', self::PDF);
        $viewer = $this->user('Peserta', ['profile_photo_path' => '..']);

        $this->as($viewer)->get('/files/profile-photo/yatim.png')->assertNotFound();
        $this->as($viewer)->get('/files/profile-photo/..%2Fletter_of_assignment%2Fsurat.pdf')->assertNotFound();
        $this->as($viewer)->get('/files/profile-photo/..')->assertNotFound();
    }

    public function test_the_layout_shows_the_photo_through_the_protected_route()
    {
        Storage::disk('local')->put('profile/foto.png', $this->png());
        $user = $this->user('Peserta', ['profile_photo_path' => 'foto.png']);

        $this->as($user)->withSession(['profile_photo_path' => 'foto.png'])->get('/profile/index')->assertOk()
            ->assertSee(route('file.profile_photo', ['filename' => 'foto.png']), false)
            ->assertDontSee('storage/profile/', false);
    }

    // ------------------------------------------------------------ spesimen TTD / sertifikat PDF

    public function test_only_letter_ticket_and_photo_have_a_file_route()
    {
        // The signature specimen is only read by the server for the certificate PDF.
        $uris = collect(app('router')->getRoutes())->map(fn ($route) => $route->uri())->filter(fn ($uri) => str_starts_with($uri, 'files/'))->sort()->values()->all();

        $this->assertSame(['files/letter-assignment/{user}', 'files/profile-photo/{filename}', 'files/ticket/{ticket}'], $uris);
    }

    private function certificatePdf(User $viewer, string $url)
    {
        // The controller reads img/... relative to the web root and the background from the public disk.
        $webRoot = sys_get_temp_dir().'/private-upload-webroot-'.uniqid();
        $files = new Filesystem();
        $files->makeDirectory($webRoot.'/img', 0777, true);
        $files->copy(public_path('img/logo.png'), $webRoot.'/img/logo.png');
        Storage::disk('public')->put('course/certificate/bg.png', $this->png());

        chdir($webRoot);
        try {
            return $this->as($viewer)->get($url);
        } finally {
            chdir(base_path());
            $files->deleteDirectory($webRoot);
        }
    }

    private function courseWithSignature(string $signPath, string $disk): Course
    {
        Storage::disk($disk)->put($signPath, $this->jpeg());

        return Course::forceCreate([
            'title' => 'Kursus Sertifikat',
            'type' => 'One',
            'order' => 1,
            'lesson_hours' => 4,
            'certificate_bg' => 'course/certificate/bg.png',
            'certificate_sign' => $signPath,
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ]);
    }

    /** dompdf embeds a JPEG unchanged (DCTDecode), so the signature bytes appear in the PDF. */
    private function assertPdfWithSignature($response, bool $withSignature = true): void
    {
        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame($withSignature, str_contains($pdf, $this->jpeg()));
        // Background, logo and stamp are always there.
        $this->assertGreaterThanOrEqual(3, substr_count($pdf, '/Subtype /Image'));
    }

    public static function signatureDisks(): array
    {
        return ['private' => ['local'], 'belum dipindah (public)' => ['public']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('signatureDisks')]
    public function test_the_participant_certificate_contains_the_signature(string $disk)
    {
        $owner = $this->user();
        $course = $this->courseWithSignature('course/certificate/x-sign-.abcjpg', $disk);
        $enrolment = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $owner->id, 'status' => 'Selesai', 'certificate_number' => '001/2026', 'feedback_at' => '2026-10-25 10:00:00']);

        $this->assertPdfWithSignature($this->certificatePdf($owner, '/mycourse/certificate?id='.$enrolment->id));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('signatureDisks')]
    public function test_the_admin_certificate_preview_contains_the_signature(string $disk)
    {
        $course = $this->courseWithSignature('course/certificate/x-sign-.abcjpg', $disk);

        $this->assertPdfWithSignature($this->certificatePdf($this->user('Admin'), '/master/course/certificate_preview?id='.$course->id));
    }

    public function test_a_missing_signature_file_does_not_break_the_certificate()
    {
        $course = $this->courseWithSignature('course/certificate/x-sign-.abcjpg', 'local');
        Storage::disk('local')->delete('course/certificate/x-sign-.abcjpg');

        $this->assertPdfWithSignature($this->certificatePdf($this->user('Admin'), '/master/course/certificate_preview?id='.$course->id), false);
    }

    // ------------------------------------------------------------ uploads:make-private

    private function legacyFiles(): void
    {
        foreach (['letter_of_assignment/a.pdf', 'ticket/fs/b.pdf', 'profile/c.png', 'course/certificate/k-sign-.dpng', 'course/certificate/k-background-.epng'] as $path) {
            Storage::disk('public')->put($path, 'isi '.$path);
        }
        Course::forceCreate(['title' => 'K', 'type' => 'One', 'order' => 1, 'lesson_hours' => 1, 'certificate_bg' => 'course/certificate/k-background-.epng', 'certificate_sign' => 'course/certificate/k-sign-.dpng']);
        // Files that are not part of these uploads stay where they are.
        Storage::disk('public')->put('course/image/gambar.png', 'gambar');
        Storage::disk('public')->put('sharing/1/info.pdf', 'info');
    }

    public function test_make_private_only_reports_without_force()
    {
        $this->legacyFiles();

        $this->artisan('uploads:make-private')
            ->expectsOutputToContain('Akan dipindah (Surat tugas): letter_of_assignment/a.pdf')
            ->expectsOutputToContain('Akan dipindah (Spesimen TTD): course/certificate/k-sign-.dpng')
            ->expectsOutputToContain('4 file akan dipindah, 0 dilewati.')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('letter_of_assignment/a.pdf');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_make_private_moves_the_files_and_can_run_again()
    {
        $this->legacyFiles();

        $this->artisan('uploads:make-private --force')
            ->expectsOutputToContain('Dipindah: 4, dilewati: 0, gagal: 0.')
            ->assertSuccessful();

        foreach (['letter_of_assignment/a.pdf', 'ticket/fs/b.pdf', 'profile/c.png', 'course/certificate/k-sign-.dpng'] as $path) {
            Storage::disk('public')->assertMissing($path);
            $this->assertSame('isi '.$path, Storage::disk('local')->get($path));
        }
        // Certificate background and public uploads stay public.
        Storage::disk('public')->assertExists('course/certificate/k-background-.epng');
        Storage::disk('local')->assertMissing('course/certificate/k-background-.epng');
        Storage::disk('public')->assertExists('course/image/gambar.png');
        Storage::disk('public')->assertExists('sharing/1/info.pdf');

        $this->artisan('uploads:make-private --force')
            ->expectsOutputToContain('Tidak ada file surat tugas, lampiran tiket, foto profil, atau spesimen TTD di disk public.')
            ->assertSuccessful();
    }

    public function test_make_private_skips_and_reports_files_on_both_disks()
    {
        Storage::disk('public')->put('ticket/fs/dobel.pdf', 'lama');
        Storage::disk('local')->put('ticket/fs/dobel.pdf', 'baru');

        $this->artisan('uploads:make-private --force')
            ->expectsOutputToContain('Lewati (sudah ada di private): ticket/fs/dobel.pdf')
            ->expectsOutputToContain('Dipindah: 0, dilewati: 1, gagal: 0.')
            ->assertSuccessful();

        $this->assertSame('baru', Storage::disk('local')->get('ticket/fs/dobel.pdf'));
        $this->assertSame('lama', Storage::disk('public')->get('ticket/fs/dobel.pdf'));
    }

    // ------------------------------------------------------------ Hapus + Anonimkan

    public function test_deleting_a_user_removes_the_files_from_the_private_and_the_public_disk()
    {
        $superAdmin = $this->user('Super Admin');
        Storage::disk('local')->put('letter_of_assignment/baru.pdf', self::PDF);
        Storage::disk('public')->put('profile/lama.png', $this->png());
        $user = $this->user('Peserta', ['file_letter_assignment' => 'letter_of_assignment/baru.pdf', 'profile_photo_path' => 'lama.png']);
        $this->ticketOf($user, 'ticket/fs/baru.pdf', 'local');
        $this->ticketOf($user, 'ticket/fs/lama.pdf', 'public');

        $this->as($superAdmin)->post('/management/user/delete', ['id' => getEncryptId($user->id)])->assertOk();

        foreach (['letter_of_assignment/baru.pdf', 'profile/lama.png', 'ticket/fs/baru.pdf', 'ticket/fs/lama.pdf'] as $path) {
            Storage::disk('local')->assertMissing($path);
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_cancelling_a_registration_removes_the_private_letter()
    {
        Storage::disk('local')->put('letter_of_assignment/batal.pdf', self::PDF);
        $user = $this->user('Peserta', ['status' => 'Pengajuan', 'file_letter_assignment' => 'letter_of_assignment/batal.pdf']);

        $this->withSession(['tmp_id' => $user->id])->post('/register/delete')->assertRedirect('/register');

        $this->assertNull(User::find($user->id));
        Storage::disk('local')->assertMissing('letter_of_assignment/batal.pdf');
    }
}
