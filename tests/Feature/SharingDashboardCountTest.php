<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Informasi SMKPO → Dashboard (Admin): the four summary cards show real
 * counts with the same visibility as the Pusat Informasi page (an entry
 * counts only when it and every folder above it are active).
 * Also: the folder form only accepts Public (1) or Private (0).
 */
class SharingDashboardCountTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/sharing/dashboard/index';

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

    private function insert(array $row, ?string $deletedAt = null): string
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
            'deleted_at' => $deletedAt,
        ], $row));

        return $id;
    }

    private function folder(string $title, ?string $parent = null, int $category = 1, ?string $deletedAt = null): string
    {
        return $this->insert(['title' => $title, 'parent_id' => $parent, 'category' => $category], $deletedAt);
    }

    private function file(string $title, string $parent, int $category = 1, ?string $deletedAt = null): string
    {
        return $this->insert(['title' => $title.'.pdf', 'parent_id' => $parent, 'file' => 'sharing/'.$parent.'/'.Str::random(6).'.pdf', 'format' => 'pdf', 'size' => 1024, 'category' => $category], $deletedAt);
    }

    /** The form shows the first message of the field (@error), so that one is checked. */
    private function assertFirstCategoryError(string $message): void
    {
        $errors = session('errors');
        $this->assertNotNull($errors, 'No validation errors in the session.');
        $this->assertSame($message, $errors->getBag('default')->first('category'));
    }

    public function test_cards_count_active_documents_and_folders_split_by_public_and_private()
    {
        $public = $this->folder('Peraturan');
        $this->file('Peraturan 1', $public);
        $this->file('Peraturan 2', $public);
        $sub = $this->folder('Arsip', $public);
        $this->file('Arsip 1', $sub);

        $private = $this->folder('Internal', null, 0);
        $this->file('Internal 1', $private, 0);

        // Not counted: a deleted file, and everything below a deleted folder.
        $this->file('Dihapus', $public, 1, '2026-11-02 08:00:00');
        $gone = $this->folder('Lama', null, 1, '2026-11-02 08:00:00');
        $this->file('Di folder lama', $gone);
        $goneSub = $this->folder('Sub lama', $gone);
        $this->file('Di sub folder lama', $goneSub, 0);

        $response = $this->as($this->user('Admin'))->get(self::URL);

        $response->assertOk()->assertViewHas('stats', [
            'documents' => 4,
            'public' => 3,
            'private' => 1,
            'folders' => 3,
        ]);
        $response->assertSeeInOrder(['Total dokumen', '4', 'Dokumen Public', '3', 'Dokumen Private', '1', 'Total kategori', '3'], false);
    }

    public function test_counts_match_the_pusat_informasi_summary()
    {
        $folder = $this->folder('Pedoman');
        $this->file('Pedoman 1', $folder);
        $this->file('Pedoman 2', $folder, 1, '2026-11-02 08:00:00');
        $hidden = $this->folder('Tersembunyi', null, 1, '2026-11-02 08:00:00');
        $this->file('Di folder tersembunyi', $hidden);

        $library = \App\Services\Sharing\InformationLibrary::load()->stats();

        $this->as($this->user('Super Admin'))->get(self::URL)->assertOk()->assertViewHas('stats', function (array $stats) use ($library) {
            return $stats['documents'] === $library['documents'] && $stats['folders'] === $library['folders'];
        });
    }

    public function test_old_rows_with_other_category_values_count_as_private_so_the_total_adds_up()
    {
        // Saved before the 0/1 validation: any value other than 1 is labelled Private in the lists.
        $odd = $this->folder('Lama', null, 2);
        $this->file('Kategori 2', $odd, 2);
        $nullFolder = $this->insert(['title' => 'Tanpa kategori', 'category' => null]);
        $this->insert(['title' => 'Tanpa kategori.pdf', 'parent_id' => $nullFolder, 'file' => 'sharing/x/a.pdf', 'format' => 'pdf', 'size' => 10, 'category' => null]);
        $public = $this->folder('Publik');
        $this->file('Publik 1', $public);

        $this->as($this->user('Admin'))->get(self::URL)->assertOk()->assertViewHas('stats', function (array $stats) {
            return $stats['documents'] === 3 && $stats['public'] === 1 && $stats['private'] === 2
                && $stats['documents'] === $stats['public'] + $stats['private'];
        });
    }

    public function test_folder_form_accepts_only_public_or_private()
    {
        $admin = $this->user('Admin');

        foreach (['2', '-1', 'x', '1.5'] as $value) {
            $this->as($admin)->post('/sharing/document/store-category', ['title' => 'Folder '.$value, 'category' => $value]);
            $this->assertFirstCategoryError('Pilih Public atau Private.');
            $this->assertDatabaseMissing('sharing_document', ['title' => 'Folder '.$value]);
        }

        foreach (['1' => 'Folder Public', '0' => 'Folder Private'] as $value => $title) {
            $this->as($admin)->post('/sharing/document/store-category', ['title' => $title, 'category' => $value])
                ->assertSessionHasNoErrors()->assertRedirect('sharing/document/index');
            $this->assertDatabaseHas('sharing_document', ['title' => $title, 'category' => (int) $value]);
        }

        $folder = $this->folder('Ubah saya', null, 0);
        foreach (['2', '-1', 'x', '1.5'] as $value) {
            $this->as($admin)->post('/sharing/document/update-category', ['id' => $folder, 'title' => 'Ubah saya', 'category' => $value]);
            $this->assertFirstCategoryError('Pilih Public atau Private.');
            $this->assertDatabaseHas('sharing_document', ['id' => $folder, 'category' => 0]);
        }

        // An empty choice keeps the existing "required" message.
        $this->as($admin)->post('/sharing/document/update-category', ['id' => $folder, 'title' => 'Ubah saya', 'category' => '']);
        $this->assertFirstCategoryError('Wajib diisi!');

        $this->as($admin)->post('/sharing/document/update-category', ['id' => $folder, 'title' => 'Ubah saya', 'category' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sharing_document', ['id' => $folder, 'category' => 1]);
    }

    public function test_empty_library_shows_zero()
    {
        $this->as($this->user('Admin'))->get(self::URL)->assertOk()->assertViewHas('stats', [
            'documents' => 0,
            'public' => 0,
            'private' => 0,
            'folders' => 0,
        ]);
    }

    public function test_participants_cannot_open_the_dashboard()
    {
        $this->as($this->user('Peserta'))->get(self::URL)->assertForbidden();
    }
}
