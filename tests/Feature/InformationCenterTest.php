<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pusat Informasi PINTeR SMKPO (Informasi SMKPO for participants):
 * summary, folder counts, latest documents from every folder, search,
 * sort and type filter, breadcrumb, empty states and output escaping.
 */
class InformationCenterTest extends TestCase
{
    use RefreshDatabase;

    private const HOME = '/file-sharing-pinter-smpko';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Carbon::setTestNow(Carbon::parse('2026-11-21 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function participant(): User
    {
        return User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function asParticipant()
    {
        $user = $this->participant();

        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function insert(array $row, ?string $at, ?string $deletedAt): string
    {
        $id = (string) Str::uuid();
        $time = Carbon::parse($at ?? '2026-11-01 08:00:00')->format('Y-m-d H:i:s.u');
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

    private function folder(string $title, ?string $parent = null, ?string $at = null, ?string $deletedAt = null): string
    {
        return $this->insert(['title' => $title, 'parent_id' => $parent], $at, $deletedAt);
    }

    private function file(string $title, ?string $parent, string $extension = 'pdf', ?string $at = null, int $size = 2516582, ?string $deletedAt = null): string
    {
        $stored = 'sharing/'.($parent ?? 'root').'/abc12345-'.Str::slug(pathinfo($title, PATHINFO_FILENAME) ?: 'dokumen').'.'.$extension;

        return $this->insert([
            'title' => $title,
            'parent_id' => $parent,
            'file' => $stored,
            'format' => $extension,
            'size' => $size,
        ], $at, $deletedAt);
    }

    // ------------------------------------------------------------ access

    public function test_guests_are_sent_to_the_login_page()
    {
        $folder = $this->folder('Regulasi');

        $this->get(self::HOME)->assertRedirect('/login');
        $this->get(self::HOME.'/view/'.$folder)->assertRedirect('/login');
    }

    // ------------------------------------------------------------ main page

    public function test_summary_counts_only_active_entries()
    {
        $regulasi = $this->folder('Regulasi Pangan Olahan');
        $this->file('Panduan.pdf', $regulasi, 'pdf', '2026-11-20 09:00:00');
        $this->file('Lama.pdf', $regulasi, 'pdf', '2026-10-01 09:00:00');
        $this->file('Terhapus.pdf', $regulasi, 'pdf', '2026-11-20 09:00:00', 1000, '2026-11-20 10:00:00');
        $this->folder('Folder Terhapus', null, null, '2026-11-02 08:00:00');
        $sub = $this->folder('Sub Folder', $regulasi);
        $this->file('Infografis.png', $sub, 'png', '2026-11-18 09:00:00');

        $html = $this->asParticipant()->get(self::HOME)->assertOk()->getContent();

        $this->assertStringContainsString('Pusat Informasi PINTeR SMKPO', $html);
        $this->assertMatchesRegularExpression('#<strong>2</strong><span>Folder</span>#', $html);
        $this->assertMatchesRegularExpression('#<strong>3</strong><span>Dokumen</span>#', $html);
        $this->assertMatchesRegularExpression('#<strong>2</strong><span>Baru 7 hari terakhir</span>#', $html);
        $this->assertStringNotContainsString('Terhapus', $html);
    }

    public function test_folder_card_shows_document_count_and_last_update()
    {
        $regulasi = $this->folder('Regulasi Pangan Olahan', null, '2026-10-01 08:00:00');
        $this->file('A.pdf', $regulasi, 'pdf', '2026-11-10 09:00:00');
        $this->file('B.docx', $regulasi, 'docx', '2026-11-18 09:00:00');
        $this->file('C.pdf', $regulasi, 'pdf', '2026-11-19 09:00:00', 1000, '2026-11-19 10:00:00');
        $sub = $this->folder('Arsip', $regulasi, '2026-10-01 08:00:00');
        $this->file('D.xlsx', $sub, 'xlsx', '2026-11-05 09:00:00');
        $this->folder('Kosong', null, '2026-09-03 08:00:00');

        $html = $this->asParticipant()->get(self::HOME)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#Regulasi Pangan Olahan</span>\s*<span class="inf-meta">\s*3 dokumen\s*&middot; diperbarui 18 Nov 2026#', $html);
        $this->assertMatchesRegularExpression('#Kosong</span>\s*<span class="inf-meta">\s*0 dokumen\s*&middot; diperbarui 3 Sep 2026#', $html);
    }

    public function test_latest_documents_come_from_every_folder_newest_first_max_eight()
    {
        $a = $this->folder('Folder A');
        $b = $this->folder('Folder B');
        $nested = $this->folder('Folder C', $b);
        for ($i = 1; $i <= 9; $i++) {
            $parent = [$a, $b, $nested][$i % 3];
            $this->file(sprintf('Dokumen %02d.pdf', $i), $parent, 'pdf', sprintf('2026-11-%02d 09:00:00', $i));
        }
        $deleted = $this->folder('Folder Terhapus', null, null, '2026-11-15 08:00:00');
        $this->file('Di folder terhapus.pdf', $deleted, 'pdf', '2026-11-20 09:00:00');

        $html = $this->asParticipant()->get(self::HOME)->assertOk()->getContent();
        $latest = substr($html, strpos($html, 'id="inf-latest-title"'));
        $grid = substr($latest, 0, strpos($latest, 'inf-table-wrap'));

        preg_match_all('#Dokumen (\d{2})\.pdf</span></h4>#', $grid, $m);
        $this->assertSame(['09', '08', '07', '06', '05', '04', '03', '02'], $m[1]);
        $this->assertStringNotContainsString('Di folder terhapus', $html);
        // Each document links to the folder it sits in.
        $this->assertStringContainsString('href="'.url(self::HOME.'/view/'.$nested).'"', $grid);
        $this->assertStringContainsString('href="'.url(self::HOME.'/view/'.$a).'"', $grid);
    }

    public function test_file_cards_show_type_size_date_and_actions()
    {
        $folder = $this->folder('Materi');
        $pdf = $this->file('Panduan Registrasi.pdf', $folder, 'pdf', '2026-11-18 09:00:00', 2516582);
        $docx = $this->file('Template Surat.docx', $folder, 'docx', '2026-11-12 09:00:00', 88064);
        $this->file('Video Cuci Tangan.mov', $folder, 'mov', '2026-10-20 09:00:00', 18874368);

        $html = $this->asParticipant()->get(self::HOME.'/view/'.$folder)->assertOk()->getContent();

        $this->assertStringContainsString('inf-kind--pdf', $html);
        $this->assertStringContainsString('inf-kind--word', $html);
        $this->assertStringContainsString('inf-kind--video', $html);
        $this->assertStringContainsString('<span class="inf-badge">DOCX</span>', $html);
        $this->assertStringContainsString('2,4 MB &middot;', $html);
        $this->assertStringContainsString('86 KB &middot;', $html);
        $this->assertStringContainsString('20 Okt 2026', $html);
        // PDF can be previewed in a new tab; Word cannot, so the button is replaced by a note.
        $this->assertStringContainsString('href="'.route('file.preview', $pdf).'" target="_blank" rel="noopener"', $html);
        $this->assertStringNotContainsString(route('file.preview', $docx), $html);
        $this->assertStringContainsString('Pratinjau tidak tersedia', $html);
        $this->assertStringContainsString('href="'.route('downloadSmkpo', $docx).'"', $html);
        // Videos are not loaded in the list.
        $this->assertStringNotContainsString('<video', $html);
    }

    public function test_the_page_does_not_load_template_assets_twice()
    {
        $html = $this->asParticipant()->get(self::HOME)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'semantic/semantic.min.css'));
        $this->assertSame(1, substr_count($html, 'semantic/semantic.min.js'));
        $this->assertSame(1, substr_count($html, 'asse/css/style.css'));
        $this->assertSame(1, substr_count($html, 'asse/js/night-mode.js'));
        $this->assertStringContainsString('css/information.css', $html);
    }

    // ------------------------------------------------------------ search, sort, filter

    public function test_search_covers_every_folder_and_names_the_source_folder()
    {
        $regulasi = $this->folder('Regulasi');
        $sub = $this->folder('Arsip 2025', $regulasi);
        $this->file('Panduan LABEL pangan.pdf', $sub);
        $this->file('Daftar BTP.xlsx', $regulasi, 'xlsx');
        $this->folder('Label & Kemasan');

        $html = $this->asParticipant()->get(self::HOME.'?q=label')->assertOk()->getContent();

        $this->assertStringContainsString('Hasil pencarian', $html);
        $this->assertStringContainsString('Panduan LABEL pangan.pdf', $html);
        $this->assertStringContainsString('Label &amp; Kemasan', $html);
        $this->assertStringNotContainsString('Daftar BTP.xlsx', $html);
        $this->assertStringContainsString('title="Buka folder Arsip 2025">Arsip 2025</a>', $html);
        // Latest documents are not repeated under the results.
        $this->assertStringNotContainsString('id="inf-latest-title"', $html);
    }

    public function test_search_matches_percent_and_underscore_literally()
    {
        $folder = $this->folder('Data');
        $this->file('Diskon 50% produk.pdf', $folder);
        $this->file('Diskon 50 produk.pdf', $folder);
        $this->file('file_a.pdf', $folder);
        $this->file('fileXa.pdf', $folder);

        $percent = $this->asParticipant()->get(self::HOME.'?q='.urlencode('50%'))->assertOk()->getContent();
        $this->assertStringContainsString('Diskon 50% produk.pdf', $percent);
        $this->assertStringNotContainsString('Diskon 50 produk.pdf', $percent);

        $underscore = $this->asParticipant()->get(self::HOME.'?q='.urlencode('file_a'))->assertOk()->getContent();
        $this->assertStringContainsString('file_a.pdf', $underscore);
        $this->assertStringNotContainsString('fileXa.pdf', $underscore);

        $quote = $this->asParticipant()->get(self::HOME.'?q='.urlencode("O'Reilly \\ %_"))->assertOk()->getContent();
        $this->assertStringContainsString('Tidak ada hasil', $quote);
    }

    public function test_search_inside_a_folder_stays_inside_that_folder()
    {
        $a = $this->folder('Folder A');
        $aSub = $this->folder('Bagian A1', $a);
        $b = $this->folder('Folder B');
        $this->file('Laporan A.pdf', $aSub);
        $this->file('Laporan B.pdf', $b);

        $html = $this->asParticipant()->get(self::HOME.'/view/'.$a.'?q=laporan')->assertOk()->getContent();

        $this->assertStringContainsString('Laporan A.pdf', $html);
        $this->assertStringNotContainsString('Laporan B.pdf', $html);
        $this->assertStringContainsString('di folder ini', $html);
    }

    public function test_type_filter_and_sort_by_name()
    {
        $folder = $this->folder('Campuran');
        $this->file('b panduan.pdf', $folder, 'pdf', '2026-11-10 09:00:00');
        $this->file('A panduan.pdf', $folder, 'pdf', '2026-11-01 09:00:00');
        $this->file('c surat.docx', $folder, 'docx', '2026-11-12 09:00:00');
        $this->file('d catatan.txt', $folder, 'txt', '2026-11-13 09:00:00');

        $pdf = $this->asParticipant()->get(self::HOME.'/view/'.$folder.'?type=pdf')->assertOk()->getContent();
        $grid = substr($pdf, 0, strpos($pdf, 'inf-table-wrap'));
        preg_match_all('#<span title="([^"]+)">#', $grid, $newest);
        $this->assertSame(['b panduan.pdf', 'A panduan.pdf'], $newest[1]);
        $this->assertStringContainsString('jenis PDF', $pdf);

        $byName = $this->asParticipant()->get(self::HOME.'/view/'.$folder.'?type=pdf&sort=name')->assertOk()->getContent();
        $grid = substr($byName, 0, strpos($byName, 'inf-table-wrap'));
        preg_match_all('#<span title="([^"]+)">#', $grid, $named);
        $this->assertSame(['A panduan.pdf', 'b panduan.pdf'], $named[1]);

        $other = $this->asParticipant()->get(self::HOME.'/view/'.$folder.'?type=other')->assertOk()->getContent();
        $this->assertStringContainsString('d catatan.txt', $other);
        $this->assertStringNotContainsString('c surat.docx', $other);

        // A type filter on the main page leaves folders out.
        $home = $this->asParticipant()->get(self::HOME.'?type=word')->assertOk()->getContent();
        $this->assertStringContainsString('c surat.docx', $home);
        $this->assertStringNotContainsString('inf-folders--results', $home);
    }

    public function test_invalid_filter_values_are_ignored()
    {
        $folder = $this->folder('Regulasi');
        $this->file('Panduan.pdf', $folder);

        foreach (['?type=exe&sort=random', '?type[]=pdf&sort[]=name&q[]=x', '?sort=name%27%20OR%201=1', '?type=PDF'] as $query) {
            $html = $this->asParticipant()->get(self::HOME.$query)->assertOk()->getContent();
            $this->assertStringNotContainsString('Hasil pencarian', $html, $query);
            $this->assertStringContainsString('<option value="newest" selected>', $html, $query);
            $this->assertStringContainsString('<option value="all" selected>', $html, $query);
        }

        $long = $this->asParticipant()->get(self::HOME.'?q='.str_repeat('a', 500))->assertOk()->getContent();
        $this->assertStringContainsString('Tidak ada hasil', $long);
    }

    // ------------------------------------------------------------ folder page

    public function test_folder_page_has_breadcrumb_back_button_and_summary_without_extra_queries()
    {
        $root = $this->folder('Regulasi');
        $middle = $this->folder('Pangan Olahan', $root);
        $leaf = $this->folder('Label', $middle, '2026-10-01 08:00:00');
        $this->file('Panduan.pdf', $leaf, 'pdf', '2026-11-18 09:00:00');
        $image = $this->file('Contoh.png', $leaf, 'png', '2026-11-02 09:00:00');

        $request = $this->asParticipant();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = $request->get(self::HOME.'/view/'.$leaf)->assertOk()->getContent();
        $queries = array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'sharing_document'));
        DB::disableQueryLog();

        $this->assertCount(1, $queries);
        $this->assertMatchesRegularExpression('#<li><a href="[^"]+">Pusat Informasi</a></li>\s*<li><a href="[^"]+'.$root.'">Regulasi</a></li>\s*<li><a href="[^"]+'.$middle.'">Pangan Olahan</a></li>\s*<li aria-current="page">Label</li>#', $html);
        $this->assertStringContainsString('href="'.url(self::HOME.'/view/'.$middle).'" class="inf-back" aria-label="Kembali ke Pangan Olahan"', $html);
        $this->assertMatchesRegularExpression('#2 dokumen\s*&middot; diperbarui <time[^>]*>18 Nov 2026</time>#', $html);
        // Image thumbnails go through the authenticated preview route (Private files are not under /storage).
        $this->assertStringContainsString('<img src="'.route('file.preview', $image).'" alt="" loading="lazy"', $html);
        $this->assertStringNotContainsString('storage/sharing/', $html);
    }

    public function test_deleted_files_and_hidden_folders_are_not_shown()
    {
        $folder = $this->folder('Aktif');
        $this->file('Masih ada.pdf', $folder);
        $this->file('Sudah dihapus.pdf', $folder, 'pdf', null, 1000, '2026-11-20 08:00:00');
        $deleted = $this->folder('Dihapus', null, null, '2026-11-20 08:00:00');
        $under = $this->folder('Di bawah folder terhapus', $deleted);
        $file = $this->file('Dokumen.pdf', $folder);

        $client = $this->asParticipant();
        $html = $client->get(self::HOME.'/view/'.$folder)->assertOk()->getContent();
        $this->assertStringContainsString('Masih ada.pdf', $html);
        $this->assertStringNotContainsString('Sudah dihapus.pdf', $html);

        $this->asParticipant()->get(self::HOME.'/view/'.$deleted)->assertNotFound();
        $this->asParticipant()->get(self::HOME.'/view/'.$under)->assertNotFound();
        // A document is not a folder.
        $this->asParticipant()->get(self::HOME.'/view/'.$file)->assertNotFound();
        $this->asParticipant()->get(self::HOME.'/view/bukan-uuid')->assertNotFound();

        $search = $this->asParticipant()->get(self::HOME.'?q=dihapus')->assertOk()->getContent();
        $this->assertStringContainsString('Tidak ada hasil', $search);
    }

    public function test_files_below_a_deleted_folder_cannot_be_downloaded_or_previewed()
    {
        Storage::fake('public');
        $active = $this->folder('Aktif');
        $deleted = $this->folder('Dihapus', null, null, '2026-11-20 08:00:00');
        $sub = $this->folder('Sub', $deleted);
        $deep = $this->folder('Dalam', $sub);
        $ids = [
            'active' => $this->file('Aktif.pdf', $active),
            'direct' => $this->file('Langsung.pdf', $deleted),
            'nested' => $this->file('Bertingkat.pdf', $deep),
        ];
        foreach ($ids as $id) {
            $row = DB::table('sharing_document')->where('id', $id)->first();
            Storage::disk('public')->put($row->file, "%PDF-1.4\n%%EOF\n");
        }

        $this->asParticipant()->get(self::HOME.'/download/'.$ids['active'])->assertOk();
        $this->asParticipant()->get(self::HOME.'/preview/'.$ids['active'])->assertOk();
        foreach (['direct', 'nested'] as $key) {
            $this->asParticipant()->get(self::HOME.'/download/'.$ids[$key])->assertNotFound();
            $this->asParticipant()->get(self::HOME.'/preview/'.$ids[$key])->assertNotFound();
        }
    }

    public function test_document_dates_are_upload_dates_labelled_diunggah()
    {
        $folder = $this->folder('Materi', null, '2026-10-01 08:00:00');
        $id = $this->file('Panduan.pdf', $folder, 'pdf', '2026-11-10 09:00:00');
        DB::table('sharing_document')->where('id', $id)->update(['updated_at' => '2026-11-18 09:00:00.000000']);

        $html = $this->asParticipant()->get(self::HOME.'/view/'.$folder)->assertOk()->getContent();

        $this->assertStringContainsString('<th scope="col" class="inf-col-date">Diunggah</th>', $html);
        $this->assertStringNotContainsString('>Diperbarui</th>', $html);
        $this->assertStringContainsString('>10 Nov 2026</time>', $html);
        $this->assertStringNotContainsString('18 Nov 2026', $html);
        // Folders keep "diperbarui".
        $this->assertMatchesRegularExpression('#1 dokumen\s*&middot; diperbarui <time[^>]*>10 Nov 2026</time>#', $html);
    }

    // ------------------------------------------------------------ empty states

    public function test_empty_states()
    {
        $this->asParticipant()->get(self::HOME)->assertOk()->assertSee('Belum ada dokumen');

        $folder = $this->folder('Kosong');
        $this->asParticipant()->get(self::HOME.'/view/'.$folder)->assertOk()->assertSee('Folder ini masih kosong');

        $this->asParticipant()->get(self::HOME.'?q=tidakada')->assertOk()
            ->assertSee('Tidak ada hasil')
            ->assertSee('Hapus pencarian');
    }

    // ------------------------------------------------------------ escaping

    public function test_titles_are_escaped_everywhere()
    {
        $xss = '<img src=x onerror=alert(1)>';
        $folder = $this->folder('Folder '.$xss);
        $sub = $this->folder('Sub '.$xss, $folder);
        $this->file('Dokumen '.$xss.'.pdf', $sub);

        $pages = [
            self::HOME,
            self::HOME.'?q=onerror',
            self::HOME.'/view/'.$folder,
            self::HOME.'/view/'.$sub,
            self::HOME.'/view/'.$sub.'?q='.urlencode($xss),
        ];
        foreach ($pages as $page) {
            $html = $this->asParticipant()->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString($xss, $html, $page);
            $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html, $page);
        }
    }
}
