<?php

namespace Tests\Feature;

use App\Models\Apps;
use App\Models\Content;
use App\Models\Course;
use App\Models\LogActivity;
use App\Models\Sharing;
use App\Models\User;
use App\Services\Upload\UploadPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengaturan -> Batas Upload (Super Admin only): one global size and file type
 * list applied on top of the function-specific rules of every upload, explicit
 * messages for files that are too large, and the Informasi SMKPO
 * upload/download fixes (validated types, no overwrite, download name, folders).
 */
class UploadLimitTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n";
    private const PNG = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR";
    private const JPG = "\xFF\xD8\xFF\xE1\x00\x10Exif";
    private const MP4 = "\x00\x00\x00\x20ftypisom\x00\x00\x02\x00isomiso2avc1mp41";

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'upload.server_limit_mb' => 64]);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role = 'Peserta'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function as(User $user)
    {
        // Informasi SMKPO routes also use the "auth" guard.
        $this->actingAs($user);

        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function file(string $name, string $content, int $padKb = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content.str_repeat("\0", $padKb * 1024));
    }

    private function saveSettings(int $mb, array $types)
    {
        app(UploadPolicy::class)->refresh();

        return $this->as($this->user('Super Admin'))->post('/setting/upload/update', [
            'upload_max_size_mb' => $mb,
            'upload_allowed_types' => $types,
        ]);
    }

    private function allTypes(): array
    {
        return array_keys(config('upload.types'));
    }

    // ------------------------------------------------------ settings page

    public function test_only_super_admin_opens_and_changes_the_upload_limits()
    {
        $this->as($this->user('Super Admin'))->get('/setting/upload/index')->assertOk()
            ->assertSee('Batas Upload')
            ->assertSee('tidak dapat dideteksi aplikasi');
        $this->as($this->user('Admin'))->get('/setting/upload/index')->assertForbidden();
        $this->as($this->user('Peserta'))->get('/setting/upload/index')->assertForbidden();
        $this->as($this->user('Admin'))->post('/setting/upload/update', ['upload_max_size_mb' => 1, 'upload_allowed_types' => ['pdf']])->assertForbidden();
        $this->as($this->user('Super Admin'))->get('/setting/upload/update')->assertStatus(405);

        $this->assertNull(Apps::first()->upload_max_size_mb);
    }

    public function test_the_menu_shows_the_upload_limits_to_super_admin_only()
    {
        $this->as($this->user('Admin'))->get('/management/user/index')->assertOk()->assertDontSee(url('setting/upload/index'));
        $this->as($this->user('Super Admin'))->get('/management/user/index')->assertOk()->assertSee(url('setting/upload/index'));
    }

    public function test_saving_the_limits_is_logged()
    {
        $types = array_values(array_diff($this->allTypes(), ['gif']));
        $this->saveSettings(20, $types)->assertRedirect(url('setting/upload/index'))->assertSessionHas('success');

        $apps = Apps::first();
        $this->assertSame(20, (int) $apps->upload_max_size_mb);
        $this->assertSame($types, json_decode($apps->upload_allowed_types, true));
        $this->assertTrue(LogActivity::where('subject', 'like', 'Merubah batas upload: ukuran maksimum 50 MB -> 20 MB; tipe dihapus: gif%')->exists());
    }

    public function test_the_size_cannot_exceed_the_server_limit()
    {
        $this->saveSettings(65, $this->allTypes())->assertSessionHasErrors('upload_max_size_mb');
        $this->assertNull(Apps::first()->upload_max_size_mb);
    }

    public function test_types_outside_the_fixed_list_are_rejected()
    {
        $this->saveSettings(10, ['pdf', 'php'])->assertSessionHasErrors('upload_allowed_types.1');
        $this->saveSettings(10, ['svg'])->assertSessionHasErrors();
        $this->assertNull(Apps::first()->upload_allowed_types);
    }

    public function test_a_setting_that_closes_an_upload_is_rejected()
    {
        // Without pdf the registration letter and the manual book could not be uploaded at all.
        $this->saveSettings(10, array_values(array_diff($this->allTypes(), ['pdf'])))
            ->assertSessionHasErrors('upload_allowed_types');
        $this->assertNull(Apps::first()->upload_allowed_types);
    }

    // -------------------------------------------- effective rules per upload

    public function test_the_effective_limit_is_the_smallest_one()
    {
        $policy = app(UploadPolicy::class);
        $this->assertSame(5120, $policy->maxKb('ticket'));
        $this->assertSame(50 * 1024, $policy->maxKb('sharing'));

        Apps::query()->update(['upload_max_size_mb' => 2, 'upload_allowed_types' => json_encode(['png', 'pdf', 'xlsx', 'ppt', 'pptx', 'doc', 'docx', 'mp4'])]);
        $policy->refresh();

        $this->assertSame(2048, $policy->maxKb('ticket'));
        $this->assertSame(300, $policy->maxKb('profile_photo'));
        $this->assertSame(['png'], $policy->types('profile_photo'));
        $this->assertSame(['mp4'], $policy->types('content_video'));
        $this->assertStringContainsString('Maksimal 2 MB', $policy->hint('ticket'));
    }

    public function test_a_file_above_the_global_limit_is_refused_with_the_limit_in_the_message()
    {
        Apps::query()->update(['upload_max_size_mb' => 1]);
        $user = $this->user();

        $this->as($user)->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => $this->file('lampiran.pdf', self::PDF, 1100),
        ])->assertSessionHasErrors(['file_support' => 'Ukuran file 1,1 MB melebihi batas 1 MB. Silakan perkecil file.']);
    }

    public function test_a_type_switched_off_globally_is_refused()
    {
        Apps::query()->update(['upload_allowed_types' => json_encode(array_values(array_diff($this->allTypes(), ['jpg'])))]);
        $user = $this->user();

        $this->as($user)->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => $this->file('foto.jpg', self::JPG),
        ])->assertSessionHasErrors('file_support');
    }

    public function test_a_script_renamed_to_an_allowed_extension_is_refused()
    {
        $this->as($this->user())->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => $this->file('lampiran.pdf', '<html><script>alert(1)</script></html>'),
        ])->assertSessionHasErrors('file_support');
    }

    private function ticket(UploadedFile $file)
    {
        return $this->as($this->user())->post('/ticket/store', [
            'subject' => 'Tes',
            'description' => 'Tes',
            'file_support' => $file,
        ]);
    }

    public static function acceptedPhotos(): array
    {
        return [
            'JPEG JFIF' => ['foto.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00"],
            'JPEG EXIF (foto HP)' => ['IMG_0001.JPG', "\xFF\xD8\xFF\xE1\x00\x10Exif\x00\x00"],
            'PNG' => ['gambar.png', self::PNG],
            'PNG bernama .jpg' => ['unduhan.jpg', self::PNG],
            'PDF' => ['lampiran.pdf', self::PDF],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('acceptedPhotos')]
    public function test_valid_files_are_accepted(string $name, string $content)
    {
        $this->ticket($this->file($name, $content))
            ->assertSessionHasNoErrors()
            ->assertRedirect(url('ticket/index'));
    }

    public function test_phone_photos_are_accepted_by_every_image_upload()
    {
        $exif = $this->file('IMG_0001.jpg', "\xFF\xD8\xFF\xE1\x00\x10Exif\x00\x00");
        foreach (['profile_photo', 'course_image', 'sub_image', 'certificate_bg', 'certificate_sign', 'app_logo'] as $point) {
            $validator = \Illuminate\Support\Facades\Validator::make(['f' => $exif], ['f' => app(UploadPolicy::class)->rules($point)]);
            $this->assertFalse($validator->fails(), $point.': '.$validator->errors()->first('f'));
        }
    }

    public function test_a_disallowed_extension_names_the_allowed_formats()
    {
        $this->ticket($this->file('foto.heic', "\x00\x00\x00\x18ftypheic"))
            ->assertSessionHasErrors(['file_support' => 'Format file .heic tidak didukung. Format yang diizinkan: jpg, jpeg, png, pdf.']);
    }

    public function test_content_that_is_not_an_allowed_type_is_refused()
    {
        $this->ticket($this->file('foto.jpg', '<html><body>bukan gambar</body></html>'))
            ->assertSessionHasErrors(['file_support' => 'File foto.jpg tidak dapat dibaca sebagai file yang valid (jpg, jpeg, png, pdf). Pastikan file tidak rusak, lalu coba lagi.']);

        $validator = \Illuminate\Support\Facades\Validator::make(['f' => $this->file('foto.jpg', self::PDF)], ['f' => app(UploadPolicy::class)->rules('profile_photo')]);
        $this->assertSame('File foto.jpg tidak dapat dibaca sebagai gambar yang valid (jpg, jpeg, png). Pastikan file tidak rusak, lalu coba lagi.', $validator->errors()->first('f'));
    }

    public function test_a_file_with_a_script_is_refused()
    {
        $this->ticket($this->file('foto.jpg', "\xFF\xD8\xFF\xE0<?php system('id'); ?>"))
            ->assertSessionHasErrors(['file_support' => 'File ditolak karena berisi konten yang tidak diizinkan.']);
    }

    public function test_a_request_above_the_server_limit_gets_an_explicit_message()
    {
        $response = $this->call('POST', '/ticket/store', [], [], [], ['CONTENT_LENGTH' => (string) (1024 * 1024 * 1024 * 4)]);

        $response->assertStatus(413);
        $response->assertSee('melebihi batas server');
        $response->assertSee('Nginx/Apache');

        $this->call('POST', '/sharing/document/upload', [], [], [], ['CONTENT_LENGTH' => (string) (1024 * 1024 * 1024 * 4), 'HTTP_ACCEPT' => 'application/json'])
            ->assertStatus(413)
            ->assertJson(['success' => false]);
    }

    public function test_upload_forms_show_the_effective_limit()
    {
        Apps::query()->update(['upload_max_size_mb' => 3]);

        $this->as($this->user())->get('/ticket/create')->assertOk()
            ->assertSee('data-upload-max-kb="3072"', false)
            ->assertSee('Maksimal 3 MB');
    }

    // -------------------------------------------------- training materials

    public function test_material_uploads_are_stored_privately()
    {
        $admin = $this->user('Admin');
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);

        $this->as($admin)->post('/master/course/'.$course->id.'/content/store', [
            'order' => 1,
            'title' => 'Video 1',
            'description' => 'Video',
            'type' => 'video',
            'file' => $this->file('video.mp4', self::MP4),
        ])->assertRedirect(url('master/course/'.$course->id.'/content/index'));

        $content = Content::where('course_id', $course->id)->firstOrFail();
        Storage::disk('local')->assertExists($content->file);
        Storage::disk('public')->assertMissing($content->file);
    }

    public function test_a_material_above_the_limit_gets_an_explicit_message()
    {
        Apps::query()->update(['upload_max_size_mb' => 1]);
        $admin = $this->user('Admin');
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);

        $this->as($admin)->post('/master/course/'.$course->id.'/content/store', [
            'order' => 1,
            'title' => 'Dokumen',
            'description' => 'Dokumen',
            'type' => 'pdf',
            'file' => $this->file('modul.pdf', self::PDF, 1100),
        ])->assertSessionHas('failed', 'Ukuran file 1,1 MB melebihi batas 1 MB. Silakan perkecil file.');
        $this->assertSame(0, Content::where('course_id', $course->id)->count());
    }

    // ------------------------------------------------------ Informasi SMKPO

    private function folder(): Sharing
    {
        return Sharing::create(['title' => 'SOP', 'category' => 1, 'user_id' => null]);
    }

    public function test_sharing_upload_keeps_files_with_the_same_name()
    {
        $admin = $this->user('Admin');
        $folder = $this->folder();

        $first = $this->as($admin)->post('/sharing/document/upload?id='.$folder->id, ['file' => $this->file('Panduan Akhir.pdf', self::PDF.'satu')]);
        $second = $this->as($admin)->post('/sharing/document/upload?id='.$folder->id, ['file' => $this->file('Panduan Akhir.pdf', self::PDF.'dua')]);
        $first->assertOk()->assertJson(['success' => true, 'title' => 'Panduan Akhir.pdf']);
        $second->assertOk();

        $files = Sharing::where('parent_id', $folder->id)->get();
        $this->assertCount(2, $files);
        $this->assertNotSame($files[0]->file, $files[1]->file);
        foreach ($files as $file) {
            Storage::disk('public')->assertExists($file->file);
        }
    }

    public function test_sharing_upload_refuses_unsupported_files_with_a_message()
    {
        $admin = $this->user('Admin');
        $folder = $this->folder();

        $this->as($admin)->postJson('/sharing/document/upload?id='.$folder->id, ['file' => $this->file('halaman.html', '<html></html>')])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->as($admin)->postJson('/sharing/document/upload?id='.$folder->id, ['file' => $this->file('palsu.pdf', '<?php echo 1;')])
            ->assertStatus(422);
        $this->assertSame(0, Sharing::where('parent_id', $folder->id)->count());
    }

    public function test_sharing_download_uses_the_title_and_refuses_folders()
    {
        $user = $this->user();
        $folder = $this->folder();
        Storage::disk('public')->put('sharing/'.$folder->id.'/ab12cd34-panduan-akhir.pdf', self::PDF);
        $file = Sharing::create(['title' => 'Panduan Akhir.pdf', 'file' => 'sharing/'.$folder->id.'/ab12cd34-panduan-akhir.pdf', 'format' => 'pdf', 'category' => 1, 'parent_id' => $folder->id]);
        $missing = Sharing::create(['title' => 'Hilang.pdf', 'file' => 'sharing/'.$folder->id.'/hilang.pdf', 'format' => 'pdf', 'category' => 1, 'parent_id' => $folder->id]);
        $outside = Sharing::create(['title' => 'Env', 'file' => '../../.env', 'format' => 'pdf', 'category' => 1, 'parent_id' => $folder->id]);

        $response = $this->as($user)->get('/file-sharing-pinter-smpko/download/'.$file->id);
        $response->assertOk();
        $this->assertStringContainsString('filename="Panduan Akhir.pdf"', (string) $response->headers->get('Content-Disposition'));

        $this->as($user)->get('/file-sharing-pinter-smpko/download/'.$folder->id)->assertNotFound();
        $this->as($user)->get('/file-sharing-pinter-smpko/download/'.$missing->id)->assertNotFound();
        $this->as($user)->get('/file-sharing-pinter-smpko/download/'.$outside->id)->assertNotFound();
        $this->as($user)->get('/file-sharing-pinter-smpko/download/bukan-uuid')->assertNotFound();
        $this->as($user)->get('/file-sharing-pinter-smpko/preview/'.$folder->id)->assertNotFound();
    }
}
