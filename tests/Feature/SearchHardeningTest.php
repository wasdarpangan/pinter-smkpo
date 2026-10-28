<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LogActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Search boxes on list pages: wildcards and apostrophes are matched literally,
 * non-string input and oversized page sizes are ignored, results are paged,
 * and search requests are rate limited.
 */
class SearchHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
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
        return $this->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function publishedCourse(string $title): Course
    {
        return Course::forceCreate(['title' => $title, 'type' => 'One', 'order' => 1, 'published_at' => now()]);
    }

    private function requirePostgres(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('ilike only exists on PostgreSQL.');
        }
    }

    public function test_like_pattern_escapes_wildcards()
    {
        $this->assertSame('%100\%%', getLikePattern('100%'));
        $this->assertSame('%a\_b%', getLikePattern('a_b'));
        $this->assertSame('%c:\\\\x%', getLikePattern('c:\\x'));
        $this->assertSame("%Jum'at%", getLikePattern("Jum'at"));
    }

    public function test_search_text_accepts_strings_only_and_caps_the_length()
    {
        $this->assertNull(getSearchText(['x']));
        $this->assertNull(getSearchText('   '));
        $this->assertSame("Jum'at", getSearchText(" Jum'at "));
        $this->assertSame(100, mb_strlen(getSearchText(str_repeat('é', 300))));
        $this->assertNull(getTextSanitation(['x']));
    }

    public static function arrayInputPages(): array
    {
        return [
            'katalog' => ['course/list?q[]=x'],
            'pembelajaran saya' => ['mycourse/index?q[]=x'],
            'manajemen user' => ['management/user/index?name[]=x&email[]=x'],
            'tiket' => ['ticket/list?subject[]=x&limit[]=5'],
            'log aktivitas' => ['logs/index?name[]=x&subject[]=x&date_from[]=x'],
            'monitoring ulasan' => ['monitoring/ulasan/index?title[]=x&name[]=x&rating[]=x'],
            'monitoring pelatihan' => ['monitoring/course/index?title[]=x&name[]=x'],
            'master pelatihan' => ['master/course/index?title[]=x&description[]=x&category[]=x'],
            'master kategori' => ['master/course/category/index?label[]=x'],
            'master submateri' => ['master/course/{course}/sub/index?title[]=x&description[]=x'],
            'master konten' => ['master/course/{course}/content/index?title[]=x&type[]=x'],
            'master pertanyaan' => ['master/course/{course}/question/index?label[]=x&answers[]=x'],
            'master kuis' => ['master/course/{course}/quiz/index?title[]=x&category[]=x'],
            'master survei pelatihan' => ['master/course/{course}/survey/index?label[]=x'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('arrayInputPages')]
    public function test_array_search_input_does_not_cause_a_server_error(string $url)
    {
        $admin = $this->user('Super Admin');
        $course = Course::forceCreate(['title' => 'Kursus Uji', 'type' => 'Many', 'order' => 1]);

        $this->as($admin)->get('/'.str_replace('{course}', $course->id, $url))->assertOk();
    }

    public function test_page_size_outside_the_offered_options_falls_back_to_ten()
    {
        $admin = $this->user('Super Admin');

        $this->as($admin)->get('/ticket/list?limit=1000000')->assertOk()
            ->assertViewHas('items', fn ($items) => $items->perPage() === 10);
        $this->as($admin)->get('/logs/index?limit=1000000')->assertOk()
            ->assertViewHas('users', fn ($users) => $users->perPage() === 10);
        $this->as($admin)->get('/logs/index?limit=50')->assertOk()
            ->assertViewHas('users', fn ($users) => $users->perPage() === 50);
    }

    public function test_catalog_is_paged()
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->publishedCourse('Pelatihan '.$i);
        }

        $this->as($this->user())->get('/course/list')->assertOk()
            ->assertViewHas('items', fn ($items) => $items->count() === 12 && $items->total() === 13);
        $this->as($this->user())->get('/course/list?page=2')->assertOk()
            ->assertViewHas('items', fn ($items) => $items->count() === 1);
    }

    public function test_wildcards_and_apostrophes_are_searched_literally()
    {
        $this->requirePostgres();
        $this->publishedCourse('SMKPO Dasar');
        $this->publishedCourse('Higiene 100%');
        $this->publishedCourse("Sanitasi Jum'at Bersih");
        $user = $this->user();

        $titles = fn ($url) => $this->as($user)->get($url)->assertOk()->viewData('items')->pluck('title')->all();

        $this->assertSame(['Higiene 100%'], $titles('/course/list?q='.urlencode('100%')));
        $this->assertSame([], $titles('/course/list?q=_'));
        $this->assertSame(["Sanitasi Jum'at Bersih"], $titles('/course/list?q='.urlencode("jum'at")));
    }

    public function test_activity_log_can_be_searched()
    {
        $this->requirePostgres();
        $admin = $this->user('Super Admin');
        $budi = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'Peserta', 'status' => 'Aktif', 'type' => 'Pelaku Usaha', 'phone_number' => '081300000001']);
        $base = ['url' => 'http://localhost/x', 'method' => 'GET', 'ip' => '127.0.0.1'];
        LogActivity::forceCreate($base + ['subject' => 'Login', 'user_id' => $budi->id, 'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-01 10:00:00']);
        LogActivity::forceCreate($base + ['subject' => 'Mengubah profil', 'user_id' => $budi->id, 'created_at' => '2026-11-03 10:00:00', 'updated_at' => '2026-11-03 10:00:00']);
        LogActivity::forceCreate($base + ['subject' => 'Login', 'user_id' => $admin->id, 'created_at' => '2026-11-03 11:00:00', 'updated_at' => '2026-11-03 11:00:00']);

        $subjects = fn ($query) => $this->as($admin)->get('/logs/index?'.$query)->assertOk()->viewData('users')->pluck('subject')->all();

        $this->assertSame(['Mengubah profil', 'Login'], $subjects('name=budi'));
        $this->assertSame(['Mengubah profil'], $subjects('subject=profil'));
        $this->assertSame(['Login', 'Mengubah profil'], $subjects('date_from=2026-11-03&date_to=2026-11-03'));
        $this->assertCount(3, $subjects('date_from=bukan-tanggal'));
    }

    public function test_search_requests_are_rate_limited_per_account()
    {
        config(['rate_limit.search_per_minute' => 3]);
        $user = $this->user();

        // On SQLite the ilike filter itself fails (redirect); only the limiter matters here.
        for ($i = 0; $i < 3; $i++) {
            $this->assertNotSame(429, $this->as($user)->get('/course/list?q=pangan')->status());
        }
        $this->as($user)->get('/course/list?q=pangan')->assertStatus(429);

        // Opening the page without a search is not counted, nor is another account.
        $this->as($user)->get('/course/list')->assertOk();
        $this->assertNotSame(429, $this->as($this->user())->get('/course/list?q=pangan')->status());
    }

    public function test_course_description_is_shown_as_text()
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1, 'published_at' => now(), 'description' => "<img src=x onerror=alert(1)>\nBaris dua"]);
        $user = $this->user();
        \App\Models\CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Belum Aktif']);

        foreach (['/mycourse/index', '/course/view?id='.$course->id] as $url) {
            $this->as($user)->get($url)->assertOk()
                ->assertDontSee('<img src=x onerror=alert(1)>', false)
                ->assertSee('&lt;img src=x onerror=alert(1)&gt;<br />', false);
        }
    }
}

