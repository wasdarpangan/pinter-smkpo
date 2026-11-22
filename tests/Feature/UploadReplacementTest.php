<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * Replacing an uploaded file: the new file is stored first, then the data is
 * saved/committed, and only then is the old file deleted. When storing the new
 * file or saving the data fails, the old file stays (and can still be opened),
 * the new file that was already stored is removed, and the user gets the same
 * failure response as before.
 */
class UploadReplacementTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n";
    private const OLD_PDF = "%PDF-1.4\n% lampiran lama\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'upload.server_limit_mb' => 64]);
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Ticket::flushEventListeners();
        Content::flushEventListeners();
        User::flushEventListeners();

        parent::tearDown();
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

    private function realUpload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    /** Writes to the disk fail (the driver reports false), reads keep working. */
    private function failWritesOn(string $disk): void
    {
        $failing = Mockery::mock(Storage::disk($disk))->makePartial();
        $failing->shouldReceive('put')->andReturn(false);
        $failing->shouldReceive('putFileAs')->andReturn(false);
        Storage::set($disk, $failing);
    }

    // ------------------------------------------------------------ lampiran tiket

    private function ticketWithAttachment(User $owner): Ticket
    {
        Storage::disk('local')->put('ticket/fs/lama.pdf', self::OLD_PDF);

        return Ticket::create([
            'user_id' => $owner->id,
            'code' => strtoupper(substr(md5($owner->id), 0, 8)),
            'subject' => 'Bantuan',
            'description' => 'Tolong',
            'file_support' => 'ticket/fs/lama.pdf',
            'status' => 'OPEN',
        ]);
    }

    private function updateTicket(User $owner, Ticket $ticket)
    {
        return $this->as($owner)->post('/ticket/update', [
            'id' => $ticket->id,
            'subject' => 'Diubah',
            'description' => 'Deskripsi baru',
            'file_support' => UploadedFile::fake()->createWithContent('baru.pdf', self::PDF),
        ]);
    }

    private function assertOldTicketAttachmentIsKept(User $owner, Ticket $ticket): void
    {
        $fresh = $ticket->fresh();
        $this->assertSame('ticket/fs/lama.pdf', $fresh->file_support);
        $this->assertSame('Bantuan', $fresh->subject);
        $this->assertSame('Tolong', $fresh->description);

        // Only the old attachment is left: the new file was removed.
        $this->assertSame(['ticket/fs/lama.pdf'], Storage::disk('local')->allFiles());

        $response = $this->as($owner)->get(route('file.ticket', ['ticket' => $ticket->id]));
        $response->assertOk();
        $this->assertSame(self::OLD_PDF, file_get_contents($response->baseResponse->getFile()->getPathname()));
    }

    public function test_ticket_attachment_is_kept_when_the_new_file_cannot_be_stored()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);
        $this->failWritesOn('local');

        $this->updateTicket($owner, $ticket)->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldTicketAttachmentIsKept($owner, $ticket);
    }

    public function test_ticket_attachment_is_kept_and_the_new_file_removed_when_saving_fails()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);
        Ticket::updating(function () {
            throw new \RuntimeException('database down');
        });

        $this->updateTicket($owner, $ticket)->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldTicketAttachmentIsKept($owner, $ticket);
    }

    public function test_ticket_attachment_is_kept_and_the_new_file_removed_when_the_commit_fails()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);
        // The ticket row is written, then the transaction fails before the commit.
        Ticket::saved(function () {
            throw new \RuntimeException('commit failed');
        });

        $this->updateTicket($owner, $ticket)->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldTicketAttachmentIsKept($owner, $ticket);
    }

    public function test_ticket_attachment_is_replaced_and_the_old_file_deleted_after_a_successful_update()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);

        $this->updateTicket($owner, $ticket)->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));

        $path = $ticket->fresh()->file_support;
        $this->assertNotSame('ticket/fs/lama.pdf', $path);
        $this->assertSame([$path], Storage::disk('local')->allFiles());
        $this->as($owner)->get(route('file.ticket', ['ticket' => $ticket->id]))->assertOk();
    }

    public function test_updating_a_ticket_without_a_new_file_keeps_the_attachment()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);

        $this->as($owner)->post('/ticket/update', ['id' => $ticket->id, 'subject' => 'Diubah', 'description' => 'Baru'])
            ->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));

        $this->assertSame('ticket/fs/lama.pdf', $ticket->fresh()->file_support);
        Storage::disk('local')->assertExists('ticket/fs/lama.pdf');
    }

    // ------------------------------------------------------------ foto profil

    private function updateProfile(User $user)
    {
        return $this->as($user)->post('/profile/update', [
            'name' => $user->name,
            'email' => $user->email,
            'nik' => $user->nik,
            'phone_number' => $user->phone_number,
            'address' => 'Jl. Baru',
            'company_name' => 'PT Uji',
            'position' => 'Staf',
            // A real UploadedFile: the fake one holds a stream that the visit log (HomeController) cannot encode.
            'profile_photo_path' => $this->realUpload('foto.png', $this->png()),
        ]);
    }

    private function userWithPhoto(): User
    {
        Storage::disk('local')->put('profile/lama.png', $this->png());

        return $this->user('Peserta', ['profile_photo_path' => 'lama.png', 'address' => 'Jl. Uji', 'company_name' => 'PT Uji', 'position' => 'Staf']);
    }

    public function test_profile_photo_is_kept_and_the_new_file_removed_when_saving_fails()
    {
        $user = $this->userWithPhoto();
        User::updating(function () {
            throw new \RuntimeException('database down');
        });

        // Same failure response as before (the error is not handled by the action).
        $this->updateProfile($user)->assertStatus(500);

        User::flushEventListeners();
        $this->assertSame('lama.png', $user->fresh()->profile_photo_path);
        $this->assertSame('Jl. Uji', $user->fresh()->address);
        $this->assertSame(['profile/lama.png'], Storage::disk('local')->allFiles());
        $this->as($user)->get(route('file.profile_photo', ['filename' => 'lama.png']))->assertOk();
    }

    public function test_profile_photo_is_kept_when_the_new_file_cannot_be_stored()
    {
        $user = $this->userWithPhoto();
        $this->failWritesOn('local');

        $this->updateProfile($user)->assertStatus(500);

        $this->assertSame('lama.png', $user->fresh()->profile_photo_path);
        $this->assertSame(['profile/lama.png'], Storage::disk('local')->allFiles());
        $this->as($user)->get(route('file.profile_photo', ['filename' => 'lama.png']))->assertOk();
    }

    public function test_profile_photo_is_replaced_after_a_successful_update()
    {
        $user = $this->userWithPhoto();

        $this->updateProfile($user)->assertSessionHasNoErrors()->assertRedirect('profile/index')
            ->assertSessionHas('profile_photo_path', $user->fresh()->profile_photo_path);

        $filename = $user->fresh()->profile_photo_path;
        $this->assertNotSame('lama.png', $filename);
        $this->assertSame(['profile/'.$filename], Storage::disk('local')->allFiles());
    }

    // ------------------------------------------------------------ file materi

    private function contentWithFile(): array
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);
        Storage::disk('local')->put('course/content/lama-materi.pdf', self::OLD_PDF);
        $content = Content::forceCreate([
            'course_id' => $course->id,
            'title' => 'Materi',
            'description' => 'Deskripsi',
            'order' => 1,
            'type' => 'pdf',
            'file' => 'course/content/lama-materi.pdf',
            'file_size' => strlen(self::OLD_PDF),
            'file_type' => 'pdf',
        ]);

        return [$course, $content];
    }

    private function updateContent(User $admin, Course $course, Content $content, array $data = [])
    {
        return $this->as($admin)->post('/master/course/'.$course->id.'/content/update', array_merge([
            'id' => $content->id,
            'order' => 1,
            'title' => 'Materi baru',
            'description' => 'Deskripsi baru',
            'type' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent('materi-baru.pdf', self::PDF),
        ], $data));
    }

    private function assertOldMaterialIsKept(User $admin, Course $course, Content $content): void
    {
        $fresh = $content->fresh();
        $this->assertSame('course/content/lama-materi.pdf', $fresh->file);
        $this->assertSame('Materi', $fresh->title);
        $this->assertSame(['course/content/lama-materi.pdf'], Storage::disk('local')->allFiles());

        $response = $this->as($admin)->get('/master/course/'.$course->id.'/content/file?id='.$content->id);
        $response->assertOk();
        $this->assertSame(self::OLD_PDF, file_get_contents($response->baseResponse->getFile()->getPathname()));
    }

    public function test_material_file_is_kept_when_the_new_file_cannot_be_stored()
    {
        $admin = $this->user('Admin');
        [$course, $content] = $this->contentWithFile();
        $this->failWritesOn('local');

        $this->updateContent($admin, $course, $content)->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldMaterialIsKept($admin, $course, $content);
    }

    public function test_material_file_is_kept_and_the_new_file_removed_when_saving_fails()
    {
        $admin = $this->user('Admin');
        [$course, $content] = $this->contentWithFile();
        Content::updating(function () {
            throw new \RuntimeException('database down');
        });

        $this->updateContent($admin, $course, $content)->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldMaterialIsKept($admin, $course, $content);
    }

    public function test_material_file_is_kept_when_switching_to_iframe_fails()
    {
        $admin = $this->user('Admin');
        [$course, $content] = $this->contentWithFile();
        Content::updating(function () {
            throw new \RuntimeException('database down');
        });

        $this->updateContent($admin, $course, $content, ['type' => 'iframe', 'link' => 'https://example.com/embed', 'duration_iframe' => 5, 'file' => null])
            ->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        $this->assertOldMaterialIsKept($admin, $course, $content);
    }

    public function test_material_file_is_replaced_and_the_old_file_deleted_after_a_successful_update()
    {
        $admin = $this->user('Admin');
        [$course, $content] = $this->contentWithFile();

        $this->updateContent($admin, $course, $content)->assertSessionHasNoErrors()
            ->assertRedirect('master/course/'.$course->id.'/content/index');

        $path = $content->fresh()->file;
        $this->assertNotSame('course/content/lama-materi.pdf', $path);
        $this->assertSame([$path], Storage::disk('local')->allFiles());
    }

    public function test_switching_a_material_to_iframe_deletes_the_old_file_after_saving()
    {
        $admin = $this->user('Admin');
        [$course, $content] = $this->contentWithFile();

        $this->updateContent($admin, $course, $content, ['type' => 'iframe', 'link' => 'https://example.com/embed', 'duration_iframe' => 5, 'file' => null])
            ->assertSessionHasNoErrors()->assertRedirect('master/course/'.$course->id.'/content/index');

        $this->assertNull($content->fresh()->file);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ------------------------------------------------------------ gambar & template sertifikat

    public function test_course_image_is_kept_and_the_new_file_removed_when_saving_fails()
    {
        $admin = $this->user('Admin');
        Storage::disk('public')->put('course/image/lama.png', $this->png());
        $course = Course::forceCreate(['title' => 'Kursus', 'description' => 'D', 'type' => 'One', 'order' => 1, 'category_id' => null, 'image' => 'course/image/lama.png']);
        Course::updating(function () {
            throw new \RuntimeException('database down');
        });

        $this->as($admin)->post('/master/course/update', [
            'id' => $course->id,
            'order' => 1,
            'title' => 'Kursus baru',
            'description' => 'D',
            'type' => 'One',
            'category_id' => 'kategori',
            'image' => UploadedFile::fake()->createWithContent('baru.png', $this->png()),
        ])->assertRedirect()->assertSessionHas('failed', 'Error proccess.');

        Course::flushEventListeners();
        $this->assertSame('course/image/lama.png', $course->fresh()->image);
        $this->assertSame(['course/image/lama.png'], Storage::disk('public')->allFiles());
    }

    public function test_certificate_files_are_kept_and_new_files_removed_when_saving_fails()
    {
        $admin = $this->user('Admin');
        Storage::disk('public')->put('course/certificate/bg-lama.png', $this->png());
        Storage::disk('local')->put('course/certificate/sign-lama.png', $this->png());
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'certificate_bg' => 'course/certificate/bg-lama.png', 'certificate_sign' => 'course/certificate/sign-lama.png']);
        Course::updating(function () {
            throw new \RuntimeException('database down');
        });

        // Same failure response as before (the error is not handled by the action).
        $this->as($admin)->post('/master/course/certificate_update', [
            'id' => $course->id,
            'certificate_bg' => UploadedFile::fake()->createWithContent('bg.png', $this->png()),
            'certificate_sign' => UploadedFile::fake()->createWithContent('ttd.png', $this->png()),
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ])->assertStatus(500);

        Course::flushEventListeners();
        $fresh = $course->fresh();
        $this->assertSame('course/certificate/bg-lama.png', $fresh->certificate_bg);
        $this->assertSame('course/certificate/sign-lama.png', $fresh->certificate_sign);
        $this->assertSame(['course/certificate/bg-lama.png'], Storage::disk('public')->allFiles());
        $this->assertSame(['course/certificate/sign-lama.png'], Storage::disk('local')->allFiles());
    }

    public function test_certificate_files_are_replaced_and_old_files_deleted_after_saving()
    {
        $admin = $this->user('Admin');
        Storage::disk('public')->put('course/certificate/bg-lama.png', $this->png());
        Storage::disk('local')->put('course/certificate/sign-lama.png', $this->png());
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'certificate_bg' => 'course/certificate/bg-lama.png', 'certificate_sign' => 'course/certificate/sign-lama.png']);

        $this->as($admin)->post('/master/course/certificate_update', [
            'id' => $course->id,
            'certificate_bg' => UploadedFile::fake()->createWithContent('bg.png', $this->png()),
            'certificate_sign' => UploadedFile::fake()->createWithContent('ttd.png', $this->png()),
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $fresh = $course->fresh();
        $this->assertSame([$fresh->certificate_bg], Storage::disk('public')->allFiles());
        $this->assertSame([$fresh->certificate_sign], Storage::disk('local')->allFiles());
    }
}
