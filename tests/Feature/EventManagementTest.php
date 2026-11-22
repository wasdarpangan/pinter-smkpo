<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\LogActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Kalender kegiatan: Admin/Super Admin mengelola di master/event/*, semua user
 * yang login melihat di event/index. Tanggal divalidasi di server, filter bulan
 * memakai irisan rentang, kegiatan terhapus tidak bisa dibuka lagi, dan
 * deskripsi tampil sebagai teks. Halaman Kalender Acara (Kalender + Agenda)
 * hanya mengubah tampilan: kategori tetap teks bebas, warna dan filter
 * kategori dihitung untuk tampilan saja (App\Support\EventCategory).
 */
class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function user(string $role = 'Admin'): User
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
        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function event(array $attributes = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Webinar Keamanan Pangan',
            'description' => 'Deskripsi kegiatan',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-10',
            'category' => 'Webinar',
        ], $attributes))->fresh();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'Pelatihan Lanjutan',
            'description' => 'Deskripsi',
            'daterange' => '2026-11-01 - 2026-11-03',
            'category' => 'Pelatihan',
        ], $override);
    }

    // ------------------------------------------------------------- Hak akses

    public function test_guest_is_redirected_to_login()
    {
        $this->get('/master/event/index')->assertRedirect('/login');
        $this->get('/event/index')->assertRedirect('/login');
    }

    public function test_participant_cannot_manage_events_but_can_view_the_calendar()
    {
        $peserta = $this->user('Peserta');

        foreach (['index', 'create'] as $action) {
            $this->as($peserta)->get('/master/event/'.$action)->assertStatus(403);
        }
        $this->as($peserta)->post('/master/event/store', $this->payload())->assertStatus(403);
        $this->as($peserta)->get('/event/index')->assertOk();
        $this->assertSame(0, Event::count());
    }

    public static function managerRoles(): array
    {
        return ['Admin' => ['Admin'], 'Super Admin' => ['Super Admin']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('managerRoles')]
    public function test_admin_and_super_admin_can_open_the_master_pages(string $role)
    {
        $admin = $this->user($role);
        $event = $this->event();

        $this->as($admin)->get('/master/event/index')->assertOk()->assertSee('Webinar Keamanan Pangan');
        $this->as($admin)->get('/master/event/create')->assertOk();
        $this->as($admin)->get('/master/event/edit?id='.$event->id)->assertOk();
        $this->as($admin)->get('/master/event/detail?id='.$event->id)->assertOk();
    }

    public static function mutatingActions(): array
    {
        return [['store'], ['update'], ['delete']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mutatingActions')]
    public function test_actions_that_change_data_refuse_get(string $action)
    {
        $event = $this->event();

        $this->as($this->user())->get('/master/event/'.$action.'?id='.$event->id)->assertStatus(405);
    }

    // ------------------------------------------------------------- Simpan/ubah

    public function test_admin_can_create_update_and_delete_an_event()
    {
        $admin = $this->user();

        $this->as($admin)->post('/master/event/store', $this->payload())
            ->assertRedirect('master/event/index');
        $event = Event::where('title', 'Pelatihan Lanjutan')->firstOrFail();
        $this->assertSame('2026-11-01', (string) $event->start_date);
        $this->assertSame('2026-11-03', (string) $event->end_date);
        $this->assertSame($admin->id, $event->created_by);

        $this->as($admin)->post('/master/event/update', $this->payload([
            'id' => $event->id,
            'title' => 'Pelatihan Lanjutan 2',
            'daterange' => '2026-11-05 - 2026-11-05',
        ]))->assertRedirect('master/event/index');
        $event->refresh();
        $this->assertSame('Pelatihan Lanjutan 2', $event->title);
        $this->assertSame('2026-11-05', (string) $event->end_date);

        $this->as($admin)->post('/master/event/delete', ['id' => getEncryptId($event->id)])
            ->assertOk()->assertJson(['status' => 'OK']);
        $this->assertNotNull($event->fresh()->deleted_at);
    }

    public static function invalidDateRanges(): array
    {
        return [
            'terbalik' => ['2026-11-10 - 2026-11-01'],
            'tanggal tidak ada' => ['2026-02-30 - 2026-03-01'],
            'bulan tidak ada' => ['2026-13-01 - 2026-13-02'],
            'format salah' => ['10/11/2026 - 12/11/2026'],
            'tanpa pemisah' => ['2026-11-10'],
            'teks' => ['abc'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidDateRanges')]
    public function test_invalid_date_range_is_a_validation_error(string $daterange)
    {
        $admin = $this->user();

        $this->as($admin)->post('/master/event/store', $this->payload(['daterange' => $daterange]))
            ->assertStatus(302)
            ->assertSessionHasErrors('daterange');
        $this->assertSame(0, Event::count());
    }

    public function test_reversed_date_range_shows_a_specific_message()
    {
        $this->as($this->user())->post('/master/event/store', $this->payload(['daterange' => '2026-11-10 - 2026-11-01']))
            ->assertSessionHasErrors(['daterange' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);
    }

    public function test_invalid_date_range_on_update_keeps_the_event()
    {
        $event = $this->event();

        $this->as($this->user())->post('/master/event/update', $this->payload([
            'id' => $event->id,
            'daterange' => '2026-11-10 - 2026-11-01',
        ]))->assertSessionHasErrors('daterange');
        $this->assertSame('2026-11-10', (string) $event->fresh()->start_date);
        $this->assertSame('Webinar Keamanan Pangan', $event->fresh()->title);
    }

    public function test_array_input_is_a_validation_error_not_a_server_error()
    {
        $this->as($this->user())->post('/master/event/store', [
            'title' => ['x'],
            'description' => ['x'],
            'daterange' => ['2026-11-01 - 2026-11-03'],
            'category' => ['x'],
        ])->assertStatus(302)->assertSessionHasErrors(['title', 'description', 'daterange', 'category']);
        $this->assertSame(0, Event::count());
    }

    public function test_category_longer_than_the_column_is_a_validation_error()
    {
        $this->as($this->user())->post('/master/event/store', $this->payload(['category' => str_repeat('a', 51)]))
            ->assertSessionHasErrors('category');
        $this->assertSame(0, Event::count());
    }

    public static function markupOnlyFields(): array
    {
        return [
            'judul' => ['title', '<b></b>'],
            'judul spasi' => ['title', '<b> </b>'],
            'deskripsi' => ['description', '<p></p>'],
            'kategori' => ['category', '<i></i>'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('markupOnlyFields')]
    public function test_markup_only_input_is_not_stored(string $field, string $value)
    {
        $this->as($this->user())->post('/master/event/store', $this->payload([$field => $value]))
            ->assertStatus(302)
            ->assertSessionHasErrors([$field => 'Wajib diisi!']);
        $this->assertSame(0, Event::count());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('markupOnlyFields')]
    public function test_markup_only_input_does_not_change_the_event(string $field, string $value)
    {
        $event = $this->event();
        $before = $event->only(['title', 'description', 'category']);

        $this->as($this->user())->post('/master/event/update', $this->payload(['id' => $event->id, $field => $value]))
            ->assertStatus(302)
            ->assertSessionHasErrors([$field => 'Wajib diisi!']);
        $this->assertSame($before, $event->fresh()->only(['title', 'description', 'category']));
    }

    // ------------------------------------------------------------- Filter daftar

    public static function invalidMonthFilters(): array
    {
        return [['abc'], ['2026-13'], ['2026-00'], ['2026'], ['2026-1'], ['date[]=x']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidMonthFilters')]
    public function test_invalid_month_filter_is_ignored(string $value)
    {
        $this->event();
        $query = str_contains($value, '=') ? $value : 'date='.urlencode($value);

        $this->as($this->user())->get('/master/event/index?'.$query)
            ->assertOk()
            ->assertSee('Webinar Keamanan Pangan');
    }

    public function test_month_filter_shows_events_that_overlap_the_month()
    {
        $this->event(['title' => 'Lintas Bulan', 'start_date' => '2026-10-25', 'end_date' => '2026-12-05']);
        $this->event(['title' => 'Mulai Akhir Bulan', 'start_date' => '2026-11-30', 'end_date' => '2026-12-02']);
        $this->event(['title' => 'Selesai Awal Bulan', 'start_date' => '2026-10-30', 'end_date' => '2026-11-01']);
        $this->event(['title' => 'Bulan Lalu', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31']);
        $this->event(['title' => 'Bulan Depan', 'start_date' => '2026-12-01', 'end_date' => '2026-12-03']);

        $this->as($this->user())->get('/master/event/index?date=2026-11')
            ->assertOk()
            ->assertSee('Lintas Bulan')
            ->assertSee('Mulai Akhir Bulan')
            ->assertSee('Selesai Awal Bulan')
            ->assertDontSee('Bulan Lalu')
            ->assertDontSee('Bulan Depan');
    }

    public function test_text_filters_match_literally()
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('ilike only exists on PostgreSQL.');
        }
        $this->event(['title' => 'Diskon 100%']);
        $this->event(['title' => 'Diskon 1000']);

        $this->as($this->user())->get('/master/event/index?title='.urlencode('100%'))
            ->assertOk()
            ->assertSee('Diskon 100%')
            ->assertDontSee('Diskon 1000');
    }

    // ------------------------------------------------------------- Data terhapus & id rusak

    public function test_deleted_event_cannot_be_opened_or_changed()
    {
        $admin = $this->user();
        $event = $this->event(['deleted_at' => now()]);

        $this->as($admin)->get('/master/event/edit?id='.$event->id)->assertNotFound();
        $this->as($admin)->get('/master/event/detail?id='.$event->id)->assertNotFound();
        $this->as($admin)->post('/master/event/update', $this->payload(['id' => $event->id]))->assertNotFound();
        $this->as($admin)->post('/master/event/delete', ['id' => getEncryptId($event->id)])->assertNotFound();
        $this->assertSame('Webinar Keamanan Pangan', $event->fresh()->title);
        $this->as($admin)->get('/master/event/index')->assertOk()->assertDontSee('Webinar Keamanan Pangan');
    }

    public function test_delete_is_rolled_back_when_the_activity_log_fails()
    {
        $event = $this->event();
        LogActivity::creating(function () {
            throw new \RuntimeException('Log Aktivitas tidak tersedia.');
        });

        $this->as($this->user())->post('/master/event/delete', ['id' => getEncryptId($event->id)])
            ->assertStatus(500)
            ->assertJson(['status' => 'FAILED']);
        $this->assertNull($event->fresh()->deleted_at);
    }

    public function test_delete_writes_the_activity_log()
    {
        $event = $this->event();

        $this->as($this->user())->post('/master/event/delete', ['id' => getEncryptId($event->id)])->assertOk();
        $this->assertTrue(LogActivity::where('subject', 'Menghapus data Event Webinar Keamanan Pangan')->exists());
    }

    public function test_success_message_escapes_the_title()
    {
        $admin = $this->user();
        $this->as($admin)->post('/master/event/store', $this->payload(['title' => 'Rapat &lt;svg onload=alert(1)&gt; A & B']))
            ->assertRedirect('master/event/index')
            ->assertSessionHas('success', 'Kegiatan <b>Rapat &amp;lt;svg onload=alert(1)&amp;gt; A &amp; B</b> berhasil disimpan.');
    }

    public static function malformedIds(): array
    {
        return [
            'bukan base64' => ['%%%'],
            'base64 tanpa pemisah' => [base64_encode('abc')],
            'uuid mentah' => ['00000000-0000-4000-8000-000000000000'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('malformedIds')]
    public function test_malformed_id_on_delete_is_not_found(string $id)
    {
        $this->as($this->user())->post('/master/event/delete', ['id' => $id])->assertNotFound();
    }

    public function test_array_id_is_not_found()
    {
        $admin = $this->user();

        $this->as($admin)->post('/master/event/delete', ['id' => ['x']])->assertNotFound();
        $this->as($admin)->get('/master/event/edit?id[]=x')->assertNotFound();
        $this->as($admin)->get('/master/event/detail?id[]=x')->assertNotFound();
    }

    public function test_detail_without_creator_still_renders()
    {
        $event = $this->event(['created_by' => null, 'updated_by' => '00000000-0000-4000-8000-000000000000']);

        $this->as($this->user())->get('/master/event/detail?id='.$event->id)
            ->assertOk()
            ->assertSee('Webinar Keamanan Pangan');
    }

    // ------------------------------------------------------------- Kalender user

    public function test_calendar_lists_active_events_as_all_day_with_exclusive_end()
    {
        $this->event(['title' => 'Satu Hari', 'start_date' => '2026-11-10', 'end_date' => '2026-11-10']);
        $this->event(['title' => 'Sudah Dihapus', 'deleted_at' => now()]);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $data = $response->viewData('data');
        $this->assertCount(1, $data);
        $this->assertSame('Satu Hari', $data[0]['title']);
        $this->assertSame('2026-11-10', $data[0]['start']);
        $this->assertSame('2026-11-11', $data[0]['end']);
        $this->assertTrue($data[0]['allDay']);
        $response->assertDontSee('Sudah Dihapus');
    }

    public function test_calendar_does_not_render_description_markup()
    {
        // Disisipkan langsung ke DB, melewati sanitasi form.
        $this->event(['title' => '<b>Judul</b>', 'description' => '<img src=x onerror=alert(1)></script><script>alert(2)</script>']);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('<img src=x', $content);
        $this->assertStringNotContainsString('</script><script>alert(2)', $content);
        $this->assertStringNotContainsString('<b>Judul</b>', $content);
        $this->assertStringNotContainsString('html: info.event', $content);
    }

    public function test_participant_can_open_the_calendar_page()
    {
        $this->event();

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $response->assertSee('Kalender Acara')
            ->assertSee('Jadwal pelatihan, webinar, dan kegiatan')
            ->assertSee('role="tablist"', false)
            ->assertSee('>Kalender</button>', false)
            ->assertSee('>Agenda</button>', false)
            ->assertSee('Acara mendatang')
            ->assertSee('Lihat semua di Agenda')
            ->assertSee('Tampilkan acara yang sudah lewat')
            ->assertSee('css/event-calendar.css', false)
            ->assertDontSee('Kalender Acara Aplikasi');
        $this->assertSame(1, substr_count($response->getContent(), '<h2'));
        $this->assertSame(now()->toDateString(), $response->viewData('today'));
    }

    public function test_calendar_page_loads_no_cdn_script()
    {
        $content = $this->as($this->user('Peserta'))->get('/event/index')->assertOk()->getContent();

        $this->assertStringNotContainsString('moment.js', $content);
        $this->assertStringNotContainsString('moment.min.js', $content);
        $this->assertStringNotContainsString('sweetalert2', $content);
        $this->assertStringNotContainsString('icon: "info"', $content);
        $this->assertStringNotContainsString('timeGridWeek', $content);
        $this->assertStringNotContainsString('timeGridDay', $content);
    }

    public function test_calendar_escapes_title_description_and_category()
    {
        // Disisipkan langsung ke DB, melewati sanitasi form.
        $this->event([
            'title' => '<b>Judul</b><script>alert(1)</script>',
            'description' => '<img src=x onerror=alert(2)>',
            'category' => '<i onmouseover=alert(3)>Kat</i>',
        ]);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();
        $content = $response->getContent();

        $this->assertStringNotContainsString('<b>Judul</b>', $content);
        $this->assertStringNotContainsString('<script>alert(1)', $content);
        $this->assertStringNotContainsString('<img src=x', $content);
        $this->assertStringNotContainsString('<i onmouseover', $content);
        // Chip filter: label dan atribut di-escape oleh Blade.
        $response->assertSee('&lt;i onmouseover=alert(3)&gt;Kat&lt;/i&gt;', false);
        $response->assertSee('data-category="&lt;i onmouseover=alert(3)&gt;kat&lt;/i&gt;"', false);
        // Data acara di JSON: tanda < > & ' " di-escape sebagai \uXXXX.
        $this->assertStringContainsString('\u003Cb\u003EJudul\u003C\/b\u003E', $content);
        // Teks dipasang lewat textContent, tidak lewat innerHTML.
        $this->assertStringNotContainsString('innerHTML', $content);
        $this->assertStringNotContainsString('insertAdjacentHTML', $content);
    }

    public function test_free_text_category_is_shown_as_is_and_grouped_only_for_display()
    {
        $this->event(['title' => 'A', 'category' => 'Rapat Koordinasi Wilayah']);
        $this->event(['title' => 'B', 'category' => 'Webinar']);
        $this->event(['title' => 'C', 'category' => ' webinar ']);
        $this->event(['title' => 'D', 'category' => 'WEBINAR']);
        $this->event(['title' => 'E', 'category' => 'Webinar Nasional']);
        $this->event(['title' => 'F', 'category' => 'Pelatihan']);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        // Nilai kategori di data acara tetap apa adanya.
        $categories = collect($response->viewData('data'))->pluck('extendedProps.category', 'title');
        $this->assertSame(' webinar ', $categories['C']);
        $this->assertSame('WEBINAR', $categories['D']);
        $this->assertSame('Rapat Koordinasi Wilayah', $categories['A']);
        $this->assertSame(' webinar ', Event::where('title', 'C')->value('category'));

        $props = collect($response->viewData('data'))->pluck('extendedProps', 'title');
        $this->assertSame('webinar', $props['C']['category_key']);
        $this->assertSame('webinar', $props['D']['category_key']);
        $this->assertSame('webinar', $props['C']['tone']);
        $this->assertSame('webinar', $props['E']['tone']);
        $this->assertSame('pelatihan', $props['F']['tone']);
        $this->assertSame('neutral', $props['A']['tone']);

        // Chip: huruf besar/kecil dan spasi tepi diabaikan; kategori lain tetap tampil.
        $chips = collect($response->viewData('categories'))->keyBy('key');
        $this->assertSame(['pelatihan', 'webinar', 'rapat koordinasi wilayah', 'webinar nasional'], $chips->keys()->all());
        $this->assertSame(3, $chips['webinar']['count']);
        $this->assertSame('Rapat Koordinasi Wilayah', $chips['rapat koordinasi wilayah']['label']);
        $response->assertSee('>Semua</button>', false)
            ->assertSee('data-category="webinar"', false)
            ->assertSee('Rapat Koordinasi Wilayah')
            ->assertSee('evc-tone--neutral', false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-category="webinar"'));
    }

    public function test_deleted_event_is_not_on_the_calendar_page()
    {
        $this->event(['title' => 'Masih Aktif', 'category' => 'Pelatihan']);
        $this->event(['title' => 'Acara Terhapus Lama', 'category' => 'Kategori Terhapus', 'deleted_at' => now()]);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $this->assertSame(['Masih Aktif'], collect($response->viewData('data'))->pluck('title')->all());
        $response->assertDontSee('Acara Terhapus Lama')->assertDontSee('Kategori Terhapus');
    }

    public function test_calendar_sends_the_inclusive_end_date_for_display()
    {
        $this->event(['title' => 'Tiga Hari', 'start_date' => '2026-11-24', 'end_date' => '2026-11-26']);
        $this->event(['title' => 'Tanpa Selesai', 'start_date' => '2026-11-27', 'end_date' => null]);

        $data = collect($this->as($this->user('Peserta'))->get('/event/index')->assertOk()->viewData('data'))->keyBy('title');

        $this->assertSame('2026-11-27', $data['Tiga Hari']['end']);
        $this->assertSame('2026-11-26', $data['Tiga Hari']['extendedProps']['end_date']);
        $this->assertSame('2026-11-28', $data['Tanpa Selesai']['end']);
        $this->assertSame('2026-11-27', $data['Tanpa Selesai']['extendedProps']['end_date']);
    }

    public function test_calendar_page_shows_today_with_the_application_time_zone()
    {
        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $label = now('Asia/Jakarta')->locale('id')->translatedFormat('l, j M Y');
        $response->assertSee('Hari ini: '.$label.' &middot; WIB (UTC+7)', false);
        $this->assertSame('WIB (UTC+7)', $response->viewData('timezoneLabel'));
    }

    public function test_calendar_today_follows_the_configured_time_zone()
    {
        config(['app.timezone' => 'Asia/Makassar']);

        $response = $this->as($this->user('Peserta'))->get('/event/index')->assertOk();

        $this->assertSame(now('Asia/Makassar')->toDateString(), $response->viewData('today'));
        $response->assertSee('WITA (UTC+8)');
    }

    public static function timeZones(): array
    {
        return [
            'WIB' => ['Asia/Jakarta', 'WIB (UTC+7)'],
            'WIB Pontianak' => ['Asia/Pontianak', 'WIB (UTC+7)'],
            'WITA' => ['Asia/Makassar', 'WITA (UTC+8)'],
            'WIT' => ['Asia/Jayapura', 'WIT (UTC+9)'],
            'UTC' => ['UTC', 'UTC (UTC+0)'],
            'setengah jam' => ['Asia/Kolkata', 'Asia/Kolkata (UTC+5:30)'],
            'negatif' => ['America/Sao_Paulo', 'America/Sao_Paulo (UTC-3)'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('timeZones')]
    public function test_time_zone_label(string $zone, string $label)
    {
        $this->assertSame($label, \App\Http\Controllers\EventController::timezoneLabel(now($zone)));
    }

    public function test_see_all_in_agenda_is_a_plain_hash_link()
    {
        $this->event();

        $this->as($this->user('Peserta'))->get('/event/index')->assertOk()
            ->assertSee('<a href="#agenda" class="evc-more" data-tab-target="agenda">Lihat semua di Agenda', false);
    }

    public function test_detail_dialog_list_only_holds_term_and_definition()
    {
        $content = $this->as($this->user('Peserta'))->get('/event/index')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<dl class="evc-dialog__body">(.*?)<\/dl>/s', $content, $match));
        $rows = preg_replace(['/<dt>.*?<\/dt>/s', '/<dd[^>]*><\/dd>/'], '', $match[1]);
        // Tanpa dt/dd, setiap div baris harus kosong.
        $this->assertSame(3, preg_match_all('/<div class="evc-dialog__row">\s*<\/div>/', $rows));
    }

    public function test_calendar_page_has_the_day_list_dialog_for_phones()
    {
        $this->event();

        $this->as($this->user('Peserta'))->get('/event/index')->assertOk()
            ->assertSee('<dialog class="evc-dialog" id="evc-day-dialog" aria-labelledby="evc-day-title">', false)
            ->assertSee('<ul class="evc-list" id="evc-day-list"></ul>', false)
            ->assertSee('Ketuk tanggal untuk melihat acaranya.')
            ->assertDontSee('acara ditandai garis warna');
    }
}
