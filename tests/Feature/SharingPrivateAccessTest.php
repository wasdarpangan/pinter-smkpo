<?php

namespace Tests\Feature;

use App\Models\Sharing;
use App\Models\User;
use App\Services\Sharing\SharingFileStorage;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Informasi SMKPO Public/Private: a Private file (the entry or any folder
 * above it is Private) is stored on the private disk and only served after
 * login; a Public file stays on the public disk (/storage/sharing/...).
 */
class SharingPrivateAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'upload.server_limit_mb' => 64]);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function as(User $actor)
    {
        return $this->actingAs($actor)->withSession([
            'id' => $actor->id,
            'name' => $actor->name,
            'role' => $actor->role,
            'session_version' => (int) $actor->session_version,
        ]);
    }

    private function insert(array $row): string
    {
        $id = (string) Str::uuid();
        $time = Carbon::parse('2026-11-01 08:00:00')->format('Y-m-d H:i:s.u');
        DB::table('sharing_document')->insert(array_merge([
            'id' => $id,
            'parent_id' => null,
            'file' => null,
            'format' => null,
            'size' => 0,
            'category' => 1,
            'created_at' => $time,
            'updated_at' => $time,
            'deleted_at' => null,
        ], $row));

        return $id;
    }

    private function folder(string $title, ?string $parent = null, int $category = 1): string
    {
        return $this->insert(['title' => $title, 'parent_id' => $parent, 'category' => $category]);
    }

    /** A file row with its content on the given disk. */
    private function file(string $parent, string $disk, int $category = 1, string $name = 'dokumen.pdf'): string
    {
        $path = 'sharing/'.$parent.'/'.Str::lower(Str::random(8)).'-'.$name;
        Storage::disk($disk)->put($path, self::PDF);

        return $this->insert([
            'title' => $name,
            'parent_id' => $parent,
            'file' => $path,
            'format' => 'pdf',
            'size' => strlen(self::PDF),
            'category' => $category,
        ]);
    }

    private function path(string $id): string
    {
        return (string) DB::table('sharing_document')->where('id', $id)->value('file');
    }

    // ------------------------------------------------------------ upload

    public function test_upload_to_a_private_folder_goes_to_the_private_disk()
    {
        $admin = $this->user('Admin');
        $private = Sharing::create(['title' => 'Internal', 'category' => 0, 'user_id' => null]);
        $public = Sharing::create(['title' => 'Umum', 'category' => 1, 'user_id' => null]);

        $this->as($admin)->post('/sharing/document/upload?id='.$private->id, ['file' => UploadedFile::fake()->createWithContent('SOP.pdf', self::PDF)])->assertOk();
        $this->as($admin)->post('/sharing/document/upload?id='.$public->id, ['file' => UploadedFile::fake()->createWithContent('Panduan.pdf', self::PDF)])->assertOk();

        $privateFile = Sharing::where('parent_id', $private->id)->firstOrFail();
        Storage::disk('local')->assertExists($privateFile->file);
        Storage::disk('public')->assertMissing($privateFile->file);

        $publicFile = Sharing::where('parent_id', $public->id)->firstOrFail();
        Storage::disk('public')->assertExists($publicFile->file);
        Storage::disk('local')->assertMissing($publicFile->file);
    }

    public function test_a_public_sub_folder_inside_a_private_folder_is_private()
    {
        $admin = $this->user('Admin');
        $root = $this->folder('Internal', null, 0);
        $sub = Sharing::create(['title' => 'Sub', 'category' => 1, 'parent_id' => $root, 'user_id' => null]);

        $this->as($admin)->post('/sharing/document/upload?id='.$sub->id, ['file' => UploadedFile::fake()->createWithContent('SOP.pdf', self::PDF)])->assertOk();

        $file = Sharing::where('parent_id', $sub->id)->firstOrFail();
        Storage::disk('local')->assertExists($file->file);
        Storage::disk('public')->assertMissing($file->file);
        $this->assertTrue(app(SharingFileStorage::class)->isPrivate($file));

        // The admin list shows the effective access of the sub folder and links to the authenticated route.
        $this->as($admin)->get('/sharing/document/view?id='.$sub->id)
            ->assertOk()
            ->assertSee(route('file.preview', $file->id), false)
            ->assertDontSee('storage/'.$file->file, false)
            ->assertSee('mengikuti folder induk');
    }

    // ------------------------------------------------------------ serving

    public function test_private_file_is_served_only_after_login()
    {
        $folder = $this->folder('Internal', null, 0);
        $file = $this->file($folder, 'local', 0);

        $this->get('/file-sharing-pinter-smpko/preview/'.$file)->assertRedirect('/login');
        $this->get('/file-sharing-pinter-smpko/download/'.$file)->assertRedirect('/login');

        $participant = $this->user('Peserta');
        $preview = $this->as($participant)->get('/file-sharing-pinter-smpko/preview/'.$file);
        $preview->assertOk();
        $this->assertStringContainsString('private', (string) $preview->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $preview->headers->get('Cache-Control'));
        $this->as($participant)->get('/file-sharing-pinter-smpko/download/'.$file)->assertOk();

        // Nothing under the public /storage folder.
        Storage::disk('public')->assertMissing($this->path($file));
    }

    public function test_public_file_stays_on_the_public_disk_and_is_served_after_login()
    {
        $folder = $this->folder('Umum');
        $file = $this->file($folder, 'public');

        Storage::disk('public')->assertExists($this->path($file));
        $response = $this->as($this->user('Peserta'))->get('/file-sharing-pinter-smpko/preview/'.$file);
        $response->assertOk();
        $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_file_on_the_other_disk_is_still_served_after_login()
    {
        // Private folder whose file was not moved yet (before sharing:sync-access).
        $folder = $this->folder('Internal', null, 0);
        $file = $this->file($folder, 'public', 0);

        $this->as($this->user('Peserta'))->get('/file-sharing-pinter-smpko/preview/'.$file)->assertOk();
    }

    public function test_paths_outside_the_sharing_folder_are_rejected()
    {
        $folder = $this->folder('Internal', null, 0);
        Storage::disk('local')->put('letter_of_assignment/rahasia.pdf', self::PDF);
        Storage::disk('local')->put('sharing/'.$folder.'/ok.pdf', self::PDF);
        $participant = $this->user('Peserta');

        foreach ([
            'sharing/../letter_of_assignment/rahasia.pdf',
            'letter_of_assignment/rahasia.pdf',
            '/etc/passwd',
            'sharing/'.$folder.'/..\\..\\letter_of_assignment/rahasia.pdf',
            "sharing/{$folder}/ok.pdf\0",
            'sharing/',
        ] as $path) {
            $id = $this->insert(['title' => 'x.pdf', 'parent_id' => $folder, 'file' => $path, 'format' => 'pdf', 'category' => 0]);
            $this->as($participant)->get('/file-sharing-pinter-smpko/preview/'.$id)->assertNotFound();
            $this->as($participant)->get('/file-sharing-pinter-smpko/download/'.$id)->assertNotFound();
        }
    }

    // ------------------------------------------------------------ category change

    public function test_changing_a_folder_to_private_moves_its_files_and_sub_folders()
    {
        $admin = $this->user('Admin');
        $root = $this->folder('Regulasi');
        $sub = $this->folder('Sub', $root);
        $a = $this->file($root, 'public');
        $b = $this->file($sub, 'public');
        $deleted = $this->file($sub, 'public');
        DB::table('sharing_document')->where('id', $deleted)->update(['deleted_at' => now()]);

        // The edit form announces how many documents change access.
        $this->as($admin)->get('/sharing/document/edit-category?id='.$root)
            ->assertOk()
            ->assertViewHas('access', fn (array $access) => $access['to_private'] === 2 && $access['to_public'] === 0 && $access['files'] === 2);

        $this->as($admin)->post('/sharing/document/update-category', ['id' => $root, 'title' => 'Regulasi', 'category' => 0])
            ->assertRedirect('sharing/document/index')
            ->assertSessionHas('success', fn ($message) => str_contains($message, '2 file dipindah'));

        foreach ([$a, $b] as $id) {
            Storage::disk('local')->assertExists($this->path($id));
            Storage::disk('public')->assertMissing($this->path($id));
        }
        // A deleted document is not moved.
        Storage::disk('public')->assertExists($this->path($deleted));

        // And back to Public.
        $this->as($admin)->get('/sharing/document/edit-category?id='.$root)
            ->assertViewHas('access', fn (array $access) => $access['to_public'] === 2 && $access['to_private'] === 0);
        $this->as($admin)->post('/sharing/document/update-category', ['id' => $root, 'title' => 'Regulasi', 'category' => 1])
            ->assertSessionHas('success', fn ($message) => str_contains($message, '2 file dipindah'));
        foreach ([$a, $b] as $id) {
            Storage::disk('public')->assertExists($this->path($id));
            Storage::disk('local')->assertMissing($this->path($id));
        }
    }

    public function test_a_public_sub_folder_under_a_private_parent_does_not_move_when_switched()
    {
        $admin = $this->user('Admin');
        $root = $this->folder('Internal', null, 0);
        $sub = $this->folder('Sub', $root, 0);
        $file = $this->file($sub, 'local', 0);

        $this->as($admin)->get('/sharing/document/edit-category?id='.$sub)
            ->assertViewHas('access', fn (array $access) => $access['parent_private'] === true && $access['to_public'] === 0);

        $this->as($admin)->post('/sharing/document/update-category', ['id' => $sub, 'title' => 'Sub', 'category' => 1])
            ->assertRedirect('sharing/document/view?id='.$root);

        Storage::disk('local')->assertExists($this->path($file));
        Storage::disk('public')->assertMissing($this->path($file));
    }

    public function test_deleting_a_private_file_moves_it_to_quarantine()
    {
        $admin = $this->user('Admin');
        $folder = $this->folder('Internal', null, 0);
        $file = $this->file($folder, 'local', 0);
        $path = $this->path($file);

        $this->as($admin)->post('/sharing/document/delete_file', ['id' => $file])->assertOk();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('quarantined_files', ['disk' => 'local', 'path' => $path, 'source_id' => $file]);
    }

    // ------------------------------------------------------------ command

    public function test_command_moves_files_to_the_disk_of_their_access_and_is_idempotent()
    {
        $private = $this->folder('Internal', null, 0);
        $public = $this->folder('Umum');
        $old = $this->file($private, 'public', 0);
        $nested = $this->file($this->folder('Sub', $private), 'public');
        $wrongPublic = $this->file($public, 'local');
        $fine = $this->file($public, 'public');

        // Report only.
        $this->artisan('sharing:sync-access')
            ->expectsOutputToContain('3 file akan dipindah (2 ke private, 1 ke public)')
            ->assertSuccessful();
        Storage::disk('public')->assertExists($this->path($old));

        $this->artisan('sharing:sync-access', ['--force' => true])
            ->expectsOutputToContain('Dipindah: 3, gagal: 0.')
            ->assertSuccessful();

        foreach ([$old, $nested] as $id) {
            Storage::disk('local')->assertExists($this->path($id));
            Storage::disk('public')->assertMissing($this->path($id));
        }
        Storage::disk('public')->assertExists($this->path($wrongPublic));
        Storage::disk('local')->assertMissing($this->path($wrongPublic));
        Storage::disk('public')->assertExists($this->path($fine));

        $this->artisan('sharing:sync-access', ['--force' => true])
            ->expectsOutputToContain('Semua file Informasi SMKPO sudah berada di disk sesuai aksesnya.')
            ->assertSuccessful();
    }

    public function test_command_keeps_both_copies_when_they_differ()
    {
        $folder = $this->folder('Internal', null, 0);
        $file = $this->file($folder, 'public', 0);
        Storage::disk('local')->put($this->path($file), self::PDF.'berbeda');

        $this->artisan('sharing:sync-access', ['--force' => true])
            ->expectsOutputToContain('Gagal memindahkan (conflict)')
            ->assertFailed();

        Storage::disk('public')->assertExists($this->path($file));
        Storage::disk('local')->assertExists($this->path($file));
    }

    // ------------------------------------------------------------ dashboard

    public function test_dashboard_counts_documents_below_a_private_folder_as_private()
    {
        $root = $this->folder('Internal', null, 0);
        $sub = $this->folder('Sub', $root);
        $this->file($sub, 'local');
        $this->file($this->folder('Umum'), 'public');

        $this->as($this->user('Admin'))->get('/sharing/dashboard/index')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['documents'] === 2 && $stats['public'] === 1 && $stats['private'] === 1);
    }
}
