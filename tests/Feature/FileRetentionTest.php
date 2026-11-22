<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use App\Models\QuarantinedFile;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Sharing;
use App\Models\Survey;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Storage\CertificateAssets;
use App\Services\Storage\DeletedFilePurger;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * Retention of uploaded files after their data is deleted:
 *
 * - public files of deleted data are moved to quarantine at once (old /storage URL 404);
 * - files:purge-deleted deletes them for good after FILE_PURGE_AFTER_DAYS, except files
 *   active data still uses and certificate files of courses with an issued certificate;
 * - the certificate background and signature are required to publish and to download;
 * - storage:orphans reports / quarantines files no table refers to.
 */
class FileRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'upload.server_limit_mb' => 64, 'retention.file_purge_after_days' => 30]);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role = 'Super Admin'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
        ])->fresh();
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

    private function course(array $attributes = []): Course
    {
        return Course::forceCreate(array_merge(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'lesson_hours' => 2], $attributes));
    }

    /** Course whose certificate background and signature both exist. */
    private function courseWithCertificate(array $attributes = []): Course
    {
        Storage::disk('public')->put('course/certificate/c-background-.png', $this->png());
        Storage::disk('local')->put('course/certificate/c-sign-.jpg', $this->jpeg());

        return $this->course(array_merge([
            'certificate_bg' => 'course/certificate/c-background-.png',
            'certificate_sign' => 'course/certificate/c-sign-.jpg',
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ], $attributes));
    }

    private function softDelete(string $table, string $id, int $daysAgo): void
    {
        DB::table($table)->where('id', $id)->update(['deleted_at' => now()->subDays($daysAgo)]);
    }

    private function purge(bool $force = true): void
    {
        $this->artisan('files:purge-deleted'.($force ? ' --force' : ''))->assertSuccessful();
    }

    // ------------------------------------------------------------ Task 1: blokir file publik

    public function test_deleting_a_course_moves_its_public_files_out_of_storage_public()
    {
        $course = $this->courseWithCertificate(['image' => 'course/image/hapus.png']);
        Storage::disk('public')->put('course/image/hapus.png', $this->png());
        Storage::disk('public')->put('course/image/aktif.png', $this->png());
        $other = $this->course(['image' => 'course/image/aktif.png']);

        $this->as($this->user())->post('/master/course/delete', ['id' => getEncryptId($course->id)])->assertOk()->assertJson(['status' => 'OK']);

        // Missing from storage/app/public = the old /storage/... URL answers 404.
        Storage::disk('public')->assertMissing('course/image/hapus.png');
        Storage::disk('public')->assertMissing('course/certificate/c-background-.png');
        Storage::disk('local')->assertExists('trash/public/course/image/hapus.png');
        Storage::disk('local')->assertExists('trash/public/course/certificate/c-background-.png');
        $this->assertSame(2, QuarantinedFile::where('source_id', $course->id)->where('reason', 'deleted')->count());

        // The data keeps its path; other data is not affected; the private signature stays.
        $this->assertSame('course/image/hapus.png', $course->fresh()->image);
        Storage::disk('public')->assertExists('course/image/aktif.png');
        $this->assertNull($other->fresh()->deleted_at);
        Storage::disk('local')->assertExists('course/certificate/c-sign-.jpg');
    }

    public function test_a_public_file_still_used_by_active_data_is_not_moved()
    {
        Storage::disk('public')->put('course/image/bersama.png', $this->png());
        $course = $this->course(['image' => 'course/image/bersama.png']);
        $this->course(['image' => 'course/image/bersama.png']);

        $this->as($this->user())->post('/master/course/delete', ['id' => getEncryptId($course->id)])->assertOk();

        Storage::disk('public')->assertExists('course/image/bersama.png');
        $this->assertSame(0, QuarantinedFile::count());
    }

    public function test_deleting_a_sub_course_moves_its_image()
    {
        $course = $this->course(['type' => 'Many']);
        Storage::disk('public')->put('course/image/sub.png', $this->png());
        $sub = $this->course(['course_id' => $course->id, 'image' => 'course/image/sub.png']);

        $this->as($this->user())->post('/master/course/'.$course->id.'/sub/delete', ['course_id' => $course->id, 'id' => getEncryptId($sub->id)])->assertOk();

        Storage::disk('public')->assertMissing('course/image/sub.png');
        Storage::disk('local')->assertExists('trash/public/course/image/sub.png');
    }

    public function test_deleting_a_shared_document_moves_the_file()
    {
        $admin = $this->user();
        $folder = Sharing::create(['title' => 'Folder', 'category' => 1, 'user_id' => $admin->id]);
        Storage::disk('public')->put('sharing/'.$folder->id.'/info.pdf', '%PDF-1.4');
        Storage::disk('public')->put('sharing/'.$folder->id.'/lain.pdf', '%PDF-1.4');
        $file = Sharing::create(['title' => 'info.pdf', 'file' => 'sharing/'.$folder->id.'/info.pdf', 'parent_id' => $folder->id, 'category' => 1, 'user_id' => $admin->id]);
        Sharing::create(['title' => 'lain.pdf', 'file' => 'sharing/'.$folder->id.'/lain.pdf', 'parent_id' => $folder->id, 'category' => 1, 'user_id' => $admin->id]);

        $this->as($admin)->post('/sharing/document/delete_file', ['id' => $file->id])->assertOk()->assertJson(['success' => true]);

        Storage::disk('public')->assertMissing('sharing/'.$folder->id.'/info.pdf');
        Storage::disk('local')->assertExists('trash/public/sharing/'.$folder->id.'/info.pdf');
        Storage::disk('public')->assertExists('sharing/'.$folder->id.'/lain.pdf');
    }

    public function test_deleting_a_shared_folder_deletes_its_contents_and_moves_their_files()
    {
        $admin = $this->user();
        $folder = Sharing::create(['title' => 'Folder', 'category' => 1, 'user_id' => $admin->id]);
        $sub = Sharing::create(['title' => 'Sub', 'parent_id' => $folder->id, 'category' => 1, 'user_id' => $admin->id]);
        $deep = Sharing::create(['title' => 'Dalam', 'parent_id' => $sub->id, 'category' => 1, 'user_id' => $admin->id]);
        $other = Sharing::create(['title' => 'Lain', 'category' => 1, 'user_id' => $admin->id]);
        $files = [];
        foreach ([[$folder, 'a.pdf'], [$sub, 'b.pdf'], [$deep, 'c.pdf'], [$other, 'd.pdf']] as [$parent, $name]) {
            $path = 'sharing/'.$parent->id.'/'.$name;
            Storage::disk('public')->put($path, '%PDF-1.4');
            $files[$name] = Sharing::create(['title' => $name, 'file' => $path, 'parent_id' => $parent->id, 'category' => 1, 'user_id' => $admin->id]);
        }

        foreach (['destroy-category', 'destroy-category-parent'] as $i => $action) {
            $target = $i === 0 ? $sub : $folder;
            $this->as($admin)->post('/sharing/document/'.$action.'?id='.urlencode(getEncryptId($target->id)), ['id' => getEncryptId($target->id)])
                ->assertOk()->assertJson(['status' => 'OK']);
        }

        foreach ([$folder, $sub, $deep, $files['a.pdf'], $files['b.pdf'], $files['c.pdf']] as $row) {
            $this->assertNotNull($row->fresh()->deleted_at, $row->title);
        }
        foreach (['a.pdf' => $folder, 'b.pdf' => $sub, 'c.pdf' => $deep] as $name => $parent) {
            Storage::disk('public')->assertMissing('sharing/'.$parent->id.'/'.$name);
            Storage::disk('local')->assertExists('trash/public/sharing/'.$parent->id.'/'.$name);
        }
        $this->assertSame(3, QuarantinedFile::where('reason', 'deleted')->where('source_table', 'sharing_document')->count());

        // Other folders are not touched.
        $this->assertNull($other->fresh()->deleted_at);
        $this->assertNull($files['d.pdf']->fresh()->deleted_at);
        Storage::disk('public')->assertExists('sharing/'.$other->id.'/d.pdf');
    }

    public function test_deleting_a_folder_also_reaches_files_inside_a_sub_folder_deleted_earlier()
    {
        $admin = $this->user();
        $folder = Sharing::create(['title' => 'Regulasi', 'category' => 1, 'user_id' => $admin->id]);
        $old = Sharing::create(['title' => 'Arsip', 'parent_id' => $folder->id, 'category' => 1, 'user_id' => $admin->id]);
        $deeper = Sharing::create(['title' => 'Lama', 'parent_id' => $old->id, 'category' => 1, 'user_id' => $admin->id]);
        $paths = ['sharing/'.$old->id.'/a.pdf', 'sharing/'.$deeper->id.'/b.pdf'];
        $rows = [];
        foreach ([[$old, $paths[0]], [$deeper, $paths[1]]] as [$parent, $path]) {
            Storage::disk('public')->put($path, '%PDF-1.4');
            $rows[] = Sharing::create(['title' => basename($path), 'file' => $path, 'parent_id' => $parent->id, 'category' => 1, 'user_id' => $admin->id]);
        }
        // Deleted before folder deletes took their contents along: the files stayed active.
        DB::table('sharing_document')->whereIn('id', [$old->id, $deeper->id])->update(['deleted_at' => '2026-11-01 08:00:00']);

        $this->as($admin)->post('/sharing/document/destroy-category', ['id' => getEncryptId($folder->id)])->assertOk();

        foreach ($rows as $row) {
            $this->assertNotNull($row->fresh()->deleted_at);
        }
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
            Storage::disk('local')->assertExists('trash/public/'.$path);
        }
        // Rows deleted earlier keep their date.
        $this->assertStringStartsWith('2026-11-01 08:00:00', (string) DB::table('sharing_document')->where('id', $old->id)->value('deleted_at'));
    }

    public function test_upload_into_a_folder_below_a_deleted_folder_is_refused()
    {
        $admin = $this->user();
        $parent = Sharing::create(['title' => 'Induk', 'category' => 1, 'user_id' => $admin->id]);
        $folder = Sharing::create(['title' => 'Anak', 'parent_id' => $parent->id, 'category' => 1, 'user_id' => $admin->id]);
        DB::table('sharing_document')->where('id', $parent->id)->update(['deleted_at' => '2026-11-01 08:00:00']);

        $this->as($admin)->postJson('/sharing/document/upload?id='.$folder->id, [
            'file' => UploadedFile::fake()->createWithContent('info.pdf', "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n"),
        ])->assertNotFound();

        $this->assertSame(0, Sharing::where('parent_id', $folder->id)->count());
        $this->assertSame([], Storage::disk('public')->allFiles('sharing'));
    }

    public function test_upload_saved_while_its_folder_is_deleted_is_undone()
    {
        $admin = $this->user();
        $folder = Sharing::create(['title' => 'Folder', 'category' => 1, 'user_id' => $admin->id]);
        // Another admin deletes the folder right after the upload row is saved.
        Sharing::created(function (Sharing $row) use ($folder) {
            if ($row->file) {
                DB::table('sharing_document')->where('id', $folder->id)->update(['deleted_at' => now()->format('Y-m-d H:i:s')]);
            }
        });

        $this->as($admin)->postJson('/sharing/document/upload?id='.$folder->id, [
            'file' => UploadedFile::fake()->createWithContent('info.pdf', "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n"),
        ])->assertStatus(409)->assertJson(['success' => false, 'message' => 'Folder sudah dihapus. File tidak disimpan.']);

        $row = Sharing::where('parent_id', $folder->id)->first();
        $this->assertNotNull($row->deleted_at);
        Storage::disk('public')->assertMissing($row->file);
        Storage::disk('local')->assertExists('trash/public/'.$row->file);
    }

    public function test_private_files_stay_in_place_when_their_data_is_deleted()
    {
        $admin = $this->user();
        $course = $this->course();
        Storage::disk('local')->put('course/content/materi.pdf', '%PDF-1.4');
        $content = Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/materi.pdf']);
        $this->as($admin)->post('/master/course/'.$course->id.'/content/delete', ['course_id' => $course->id, 'id' => getEncryptId($content->id)])->assertOk();

        $owner = $this->user('Peserta');
        Storage::disk('local')->put('ticket/fs/lampiran.pdf', '%PDF-1.4');
        $ticket = Ticket::create(['user_id' => $owner->id, 'code' => 'T1', 'subject' => 'S', 'description' => 'D', 'file_support' => 'ticket/fs/lampiran.pdf', 'status' => 'OPEN']);
        $this->as($owner)->post('/ticket/delete', ['id' => getEncryptId($ticket->id)])->assertOk();

        Storage::disk('local')->assertExists('course/content/materi.pdf');
        Storage::disk('local')->assertExists('ticket/fs/lampiran.pdf');
        $this->assertSame(0, QuarantinedFile::count());
        // Access to the deleted ticket attachment is refused.
        $this->as($owner)->get(route('file.ticket', ['ticket' => $ticket->id]))->assertNotFound();
    }

    // ------------------------------------------------------------ Task 2: hapus permanen setelah N hari

    public function test_purge_only_reports_without_force()
    {
        Storage::disk('local')->put('course/content/lama.pdf', '%PDF-1.4');
        $content = Content::forceCreate(['course_id' => $this->course()->id, 'title' => 'M', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/lama.pdf']);
        $this->softDelete('contents', $content->id, 40);

        $this->artisan('files:purge-deleted')
            ->expectsOutputToContain('Akan dihapus [Materi')
            ->expectsOutputToContain('1 file akan dihapus')
            ->assertSuccessful();

        Storage::disk('local')->assertExists('course/content/lama.pdf');
    }

    public function test_purge_respects_the_retention_days()
    {
        $course = $this->course();
        Storage::disk('local')->put('course/content/31.pdf', 'a');
        Storage::disk('local')->put('course/content/29.pdf', 'b');
        $old = Content::forceCreate(['course_id' => $course->id, 'title' => 'A', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/31.pdf']);
        $recent = Content::forceCreate(['course_id' => $course->id, 'title' => 'B', 'order' => 2, 'type' => 'pdf', 'file' => 'course/content/29.pdf']);
        $this->softDelete('contents', $old->id, 31);
        $this->softDelete('contents', $recent->id, 29);

        // A public image deleted 29 days ago (before blocking existed) is moved to quarantine, not deleted.
        Storage::disk('public')->put('course/image/29.png', $this->png());
        $sub = $this->course(['image' => 'course/image/29.png']);
        $this->softDelete('courses', $sub->id, 29);

        $this->purge();

        Storage::disk('local')->assertMissing('course/content/31.pdf');
        Storage::disk('local')->assertExists('course/content/29.pdf');
        Storage::disk('public')->assertMissing('course/image/29.png');
        Storage::disk('local')->assertExists('trash/public/course/image/29.png');

        // With a shorter retention the remaining files go as well.
        config(['retention.file_purge_after_days' => 7]);
        $this->purge();
        Storage::disk('local')->assertMissing('course/content/29.pdf');
        Storage::disk('local')->assertMissing('trash/public/course/image/29.png');
        $this->assertNotNull(QuarantinedFile::first()->purged_at);
    }

    public function test_files_used_by_active_data_are_not_deleted()
    {
        Storage::disk('local')->put('course/content/dipakai.pdf', 'a');
        $content = Content::forceCreate(['course_id' => $this->course()->id, 'title' => 'A', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/dipakai.pdf']);
        $this->softDelete('contents', $content->id, 60);
        // A participant record that was not deleted still refers to the file.
        CourseUserContent::forceCreate(['content_id' => $content->id, 'file' => 'course/content/dipakai.pdf', 'title' => 'A']);

        $this->artisan('files:purge-deleted --force')->expectsOutputToContain('Disimpan (masih dipakai data aktif)')->assertSuccessful();

        Storage::disk('local')->assertExists('course/content/dipakai.pdf');
    }

    public function test_certificate_files_are_kept_while_a_certificate_was_issued()
    {
        $participant = $this->user('Peserta');

        // Course with a certificate issued through one of its sub-courses' enrolment.
        $withCertificate = $this->courseWithCertificate(['type' => 'Many']);
        $sub = $this->course(['course_id' => $withCertificate->id]);
        CourseUser::forceCreate(['course_id' => $sub->id, 'user_id' => $participant->id, 'status' => 'Selesai', 'certificate_number' => '001/X/2026']);
        $this->as($this->user())->post('/master/course/delete', ['id' => getEncryptId($withCertificate->id)])->assertOk();
        $this->softDelete('courses', $withCertificate->id, 90);

        // Course without any issued certificate.
        Storage::disk('public')->put('course/certificate/n-background-.png', $this->png());
        Storage::disk('local')->put('course/certificate/n-sign-.jpg', $this->jpeg());
        $without = $this->course(['certificate_bg' => 'course/certificate/n-background-.png', 'certificate_sign' => 'course/certificate/n-sign-.jpg']);
        $this->softDelete('courses', $without->id, 90);

        $this->purge();

        Storage::disk('local')->assertExists('trash/public/course/certificate/c-background-.png');
        Storage::disk('local')->assertExists('course/certificate/c-sign-.jpg');
        Storage::disk('public')->assertMissing('course/certificate/n-background-.png');
        Storage::disk('local')->assertMissing('course/certificate/n-sign-.jpg');
        $this->assertTrue(app(CertificateAssets::class)->hasIssuedCertificate($withCertificate->id));
        $this->assertFalse(app(CertificateAssets::class)->hasIssuedCertificate($without->id));
    }

    public function test_purge_can_run_again_and_logs_every_deleted_file()
    {
        Log::spy();
        Storage::disk('local')->put('ticket/fs/lama.pdf', 'a');
        $ticket = Ticket::create(['user_id' => $this->user('Peserta')->id, 'code' => 'T2', 'subject' => 'S', 'description' => 'D', 'file_support' => 'ticket/fs/lama.pdf', 'status' => 'OPEN']);
        $this->softDelete('tickets', $ticket->id, 45);

        $this->artisan('files:purge-deleted --force')->expectsOutputToContain('Dihapus: 1')->assertSuccessful();
        $this->artisan('files:purge-deleted --force')->expectsOutputToContain('Dihapus: 0')->assertSuccessful();

        Storage::disk('local')->assertMissing('ticket/fs/lama.pdf');
        Log::shouldHaveReceived('info')->with('Retensi file: file dihapus permanen', Mockery::on(fn ($context) => $context['path'] === 'ticket/fs/lama.pdf' && $context['jenis'] === 'Lampiran tiket'))->once();
    }

    public function test_quarantined_orphans_are_deleted_after_the_retention_days()
    {
        Storage::disk('local')->put('trash/public/x/lama.png', 'a');
        Storage::disk('local')->put('trash/public/x/baru.png', 'b');
        QuarantinedFile::create(['disk' => 'public', 'path' => 'x/lama.png', 'quarantine_path' => 'trash/public/x/lama.png', 'reason' => 'orphan', 'quarantined_at' => now()->subDays(31)]);
        QuarantinedFile::create(['disk' => 'public', 'path' => 'x/baru.png', 'quarantine_path' => 'trash/public/x/baru.png', 'reason' => 'orphan', 'quarantined_at' => now()->subDays(5)]);

        $this->purge();

        Storage::disk('local')->assertMissing('trash/public/x/lama.png');
        Storage::disk('local')->assertExists('trash/public/x/baru.png');
    }

    public function test_the_purge_runs_once_a_day_after_the_response_without_cron()
    {
        Storage::disk('local')->put('course/content/harian.pdf', 'a');
        $content = Content::forceCreate(['course_id' => $this->course()->id, 'title' => 'A', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/harian.pdf']);
        $this->softDelete('contents', $content->id, 40);

        $this->get('/login')->assertOk();

        Storage::disk('local')->assertMissing('course/content/harian.pdf');
        $this->assertTrue(Cache::has(DeletedFilePurger::CACHE_KEY));

        // Not again the same day.
        Storage::disk('local')->put('course/content/harian2.pdf', 'b');
        $second = Content::forceCreate(['course_id' => $this->course()->id, 'title' => 'B', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/harian2.pdf']);
        $this->softDelete('contents', $second->id, 40);
        $this->get('/login')->assertOk();
        Storage::disk('local')->assertExists('course/content/harian2.pdf');
    }

    public function test_the_daily_purge_stops_at_the_batch_size_and_continues_next_time()
    {
        config(['retention.purge_batch_size' => 1]);
        foreach (['a', 'b'] as $name) {
            Storage::disk('local')->put('course/content/'.$name.'.pdf', $name);
            $content = Content::forceCreate(['course_id' => $this->course()->id, 'title' => $name, 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/'.$name.'.pdf']);
            $this->softDelete('contents', $content->id, 40);
        }

        $this->get('/login')->assertOk();
        $this->assertCount(1, Storage::disk('local')->allFiles('course/content'));
        // Backlog left: the next visitor continues.
        $this->assertFalse(Cache::has(DeletedFilePurger::CACHE_KEY));

        $this->get('/login')->assertOk();
        $this->assertCount(0, Storage::disk('local')->allFiles('course/content'));
    }

    // ------------------------------------------------------------ Task 3: validasi background dan TTD

    /** Course that passes every publish check except the certificate. */
    private function publishableCourse(array $attributes = []): Course
    {
        $course = $this->course($attributes);
        for ($i = 1; $i <= 30; $i++) {
            Question::forceCreate(['course_id' => $course->id, 'type' => 'Biasa', 'label' => 'Soal '.$i, 'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]), 'correct_answer' => 1]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Pre', 'category' => 'Pre Test', 'duration' => 600, 'score_min' => 0, 'total_soal' => 10]);
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 10]);
        Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi', 'order' => 1]);
        Survey::forceCreate(['course_id' => $course->id, 'label' => 'Survei', 'order' => 1]);

        return $course;
    }

    private function publish(Course $course): array
    {
        return $this->as($this->user())->post('/master/course/publish', ['id' => getEncryptId($course->id)])->json();
    }

    public function test_publish_requires_both_background_and_signature()
    {
        Storage::disk('public')->put('course/certificate/bg.png', $this->png());
        $course = $this->publishableCourse(['certificate_bg' => 'course/certificate/bg.png']);

        $this->assertSame(['status' => 'FAILED', 'message' => CertificateAssets::PUBLISH_MESSAGE], $this->publish($course));
        $this->assertNull($course->fresh()->published_at);

        Storage::disk('local')->put('course/certificate/sign.jpg', $this->jpeg());
        $course->forceFill(['certificate_sign' => 'course/certificate/sign.jpg'])->save();
        $this->assertSame('OK', $this->publish($course)['status']);
        $this->assertNotNull($course->fresh()->published_at);
    }

    public function test_publish_is_refused_when_a_certificate_file_is_missing_from_storage()
    {
        Storage::disk('local')->put('course/certificate/sign.jpg', $this->jpeg());
        $course = $this->publishableCourse(['certificate_bg' => 'course/certificate/hilang.png', 'certificate_sign' => 'course/certificate/sign.jpg']);

        $this->assertSame(['status' => 'FAILED', 'message' => CertificateAssets::PUBLISH_MESSAGE], $this->publish($course));
    }

    public function test_saving_a_course_warns_when_the_certificate_is_incomplete()
    {
        $category = \App\Models\Reference::forceCreate(['type' => 'Kategori Pembelajaran', 'label' => 'Umum', 'order' => 1]);
        $admin = $this->user();

        $this->as($admin)->post('/master/course/store', [
            'order' => 1, 'title' => 'Baru', 'description' => 'Deskripsi', 'type' => 'One', 'category_id' => $category->id,
            'image' => UploadedFile::fake()->createWithContent('gambar.png', $this->png()),
        ])->assertRedirect('master/course/index')
            ->assertSessionHas('success')
            ->assertSessionHas('warning', fn ($warning) => str_contains($warning, CertificateAssets::WARNING_MESSAGE) && str_contains($warning, 'master/course/certificate?id='));

        $course = Course::where('title', 'Baru')->firstOrFail();
        $update = fn () => $this->as($admin)->post('/master/course/update', ['id' => $course->id, 'order' => 1, 'title' => 'Baru', 'description' => 'Ubah', 'type' => 'One', 'category_id' => $category->id]);
        $update()->assertSessionHas('warning');

        Storage::disk('public')->put('course/certificate/bg.png', $this->png());
        Storage::disk('local')->put('course/certificate/sign.jpg', $this->jpeg());
        $course->forceFill(['certificate_bg' => 'course/certificate/bg.png', 'certificate_sign' => 'course/certificate/sign.jpg'])->save();
        $update()->assertSessionHas('success')->assertSessionMissing('warning');
    }

    public function test_uploading_a_question_bank_warns_when_the_certificate_is_incomplete()
    {
        $course = $this->course(['type' => 'Many']);
        $sub = $this->course(['course_id' => $course->id]);

        $sheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $sheet->getActiveSheet();
        $ws->fromArray([null, 'Soal satu', 'A', 'B', 'C', 'D', 1, 'Biasa'], null, 'A3');
        $path = tempnam(sys_get_temp_dir(), 'soal').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sheet))->save($path);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        // A sub-course question bank: the certificate of the parent course is checked.
        $this->as($this->user())->post('/master/course/'.$sub->id.'/question/upload', [
            'course_id' => $sub->id,
            'excel' => new UploadedFile($path, 'format-soal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertSessionHas('success')
            ->assertSessionHas('warning', fn ($warning) => str_contains($warning, 'master/course/certificate?id='.$course->id));
    }

    public function test_the_course_list_marks_an_incomplete_certificate()
    {
        $this->courseWithCertificate(['title' => 'Lengkap']);
        $this->course(['title' => 'Belum']);

        $response = $this->as($this->user())->get('/master/course/index')->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'Sertifikat belum lengkap</a>'));
    }

    private function certificateDownload(User $viewer, CourseUser $enrolment)
    {
        $webRoot = sys_get_temp_dir().'/retention-webroot-'.uniqid();
        $files = new Filesystem();
        $files->makeDirectory($webRoot.'/img', 0777, true);
        $files->copy(public_path('img/logo.png'), $webRoot.'/img/logo.png');
        chdir($webRoot);
        try {
            return $this->as($viewer)->from('/mycertificate/index')->get('/mycourse/certificate?id='.$enrolment->id);
        } finally {
            chdir(base_path());
            $files->deleteDirectory($webRoot);
        }
    }

    public function test_certificate_download_with_a_missing_file_shows_a_message_and_logs_it()
    {
        Log::spy();
        $owner = $this->user('Peserta');
        $course = $this->courseWithCertificate();
        $enrolment = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $owner->id, 'status' => 'Selesai', 'certificate' => true, 'certificate_number' => '001/X/2026', 'feedback_at' => '2026-10-25 10:00:00']);

        Storage::disk('public')->delete('course/certificate/c-background-.png');
        $this->certificateDownload($owner, $enrolment)->assertRedirect('/mycertificate/index')->assertSessionHas('failed', CertificateAssets::DOWNLOAD_MESSAGE);

        Storage::disk('public')->put('course/certificate/c-background-.png', $this->png());
        Storage::disk('local')->delete('course/certificate/c-sign-.jpg');
        $this->certificateDownload($owner, $enrolment)->assertRedirect('/mycertificate/index')->assertSessionHas('failed', CertificateAssets::DOWNLOAD_MESSAGE);

        Log::shouldHaveReceived('warning')->with('Sertifikat: file template tidak ditemukan saat unduh sertifikat', Mockery::type('array'))->twice();
    }

    public function test_certificate_of_a_deleted_course_is_still_made_from_the_quarantined_background()
    {
        $owner = $this->user('Peserta');
        $course = $this->courseWithCertificate();
        $enrolment = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $owner->id, 'status' => 'Selesai', 'certificate' => true, 'certificate_number' => '001/X/2026', 'feedback_at' => '2026-10-25 10:00:00']);
        $this->as($this->user())->post('/master/course/delete', ['id' => getEncryptId($course->id)])->assertOk();
        Storage::disk('public')->assertMissing('course/certificate/c-background-.png');

        $response = $this->certificateDownload($owner, $enrolment);
        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    // ------------------------------------------------------------ Task 4: laporan file yatim

    private function old(string $disk, string $path, string $content = 'x'): void
    {
        Storage::disk($disk)->put($path, $content);
        touch(Storage::disk($disk)->path($path), now()->subDays(2)->getTimestamp());
    }

    public function test_orphans_are_reported_and_moved_but_referenced_files_are_not_touched()
    {
        $this->old('public', 'course/image/dipakai.png');
        $this->old('public', 'course/image/yatim.png');
        $this->old('public', 'config/logo_lama.png');
        $this->old('local', 'course/content/dipakai.pdf');
        $this->old('local', 'course/content/yatim.pdf');
        $this->old('local', 'profile/foto.png');
        $this->old('local', 'framework/cache/data');
        $this->old('local', 'logs/laravel.log');
        $this->old('public', '.gitignore');
        Storage::disk('public')->put('course/image/baru.png', 'x'); // just uploaded: skipped

        $deleted = $this->course(['image' => 'course/image/dipakai.png']);
        $this->softDelete('courses', $deleted->id, 3);
        Content::forceCreate(['course_id' => $deleted->id, 'title' => 'M', 'order' => 1, 'type' => 'pdf', 'file' => 'course/content/dipakai.pdf']);
        $this->user('Peserta')->forceFill(['profile_photo_path' => 'foto.png'])->save();

        $this->artisan('storage:orphans')
            ->expectsOutputToContain('3 file yatim')
            ->assertSuccessful();
        Storage::disk('public')->assertExists('course/image/yatim.png');

        $this->artisan('storage:orphans --force')->expectsOutputToContain('Dipindah ke karantina: 3, gagal: 0.')->assertSuccessful();

        Storage::disk('public')->assertMissing('course/image/yatim.png');
        Storage::disk('public')->assertMissing('config/logo_lama.png');
        Storage::disk('local')->assertMissing('course/content/yatim.pdf');
        Storage::disk('local')->assertExists('trash/public/course/image/yatim.png');
        Storage::disk('local')->assertExists('trash/local/course/content/yatim.pdf');
        $this->assertSame(3, QuarantinedFile::where('reason', 'orphan')->count());

        foreach ([['public', 'course/image/dipakai.png'], ['public', 'course/image/baru.png'], ['public', '.gitignore'], ['local', 'course/content/dipakai.pdf'], ['local', 'profile/foto.png'], ['local', 'framework/cache/data'], ['local', 'logs/laravel.log']] as [$disk, $path]) {
            Storage::disk($disk)->assertExists($path);
        }

        // Quarantined files are not reported again; they are purged after N days.
        $this->artisan('storage:orphans')->expectsOutputToContain('Tidak ada file yatim')->assertSuccessful();
        QuarantinedFile::query()->update(['quarantined_at' => now()->subDays(31)]);
        $this->purge();
        Storage::disk('local')->assertMissing('trash/public/course/image/yatim.png');
    }

    // ------------------------------------------------------------ Task 5: masa simpan log

    public function test_daily_log_keeps_30_days_by_default()
    {
        $this->assertSame(30, config('logging.channels.daily.days'));
    }
}
