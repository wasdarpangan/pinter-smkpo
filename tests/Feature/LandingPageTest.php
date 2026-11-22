<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use App\Services\Landing\LandingStatistics;
use App\Services\Privacy\PendingRegistrationPurger;
use App\Services\Settings\AppSettingCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Public landing page at "/": Masuk/Daftar for visitors, "Ke Dashboard" for a
 * logged-in user, aggregate statistics cached in Redis for 60 minutes, and
 * every "please log in" redirect now ends on /login instead of "/".
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia#1';

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config([
            'app.env' => 'local',
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '',
            // No Redis unless a test plugs in a fake one.
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
        ]);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => bcrypt(self::PASSWORD),
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function course(array $attributes = []): Course
    {
        return Course::forceCreate(array_merge([
            'title' => 'Pelatihan',
            'type' => 'One',
            'order' => 1,
            'published_at' => now(),
        ], $attributes));
    }

    private function question(Course $course, array $attributes = []): Question
    {
        return Question::forceCreate(array_merge([
            'course_id' => $course->id,
            'type' => 'Pilihan Ganda',
            'label' => 'Soal rahasia '.$course->id,
            'answers' => json_encode([['order' => 1, 'label' => 'Benar'], ['order' => 2, 'label' => 'Salah']]),
            'correct_answer' => 1,
        ], $attributes));
    }

    /** Active participants already present (the users migration seeds one). */
    private function existingActiveParticipants(): int
    {
        return User::where('role', 'Peserta')->where('status', 'Aktif')->whereNull('deleted_at')->count();
    }

    private function fakeRedis()
    {
        return new class {
            public $data = [];
            public $commands = [];

            public function ping()
            {
                return true;
            }

            public function get($key)
            {
                $this->commands[] = ['get', $key];

                return $this->data[$key] ?? null;
            }

            public function set($key, $value, $mode = null, $ttl = null)
            {
                $this->data[$key] = $value;
                $this->commands[] = ['set', $key, $mode, $ttl];
            }

            public function del($key)
            {
                unset($this->data[$key]);
            }
        };
    }

    /** Redis that answers PING but refuses every read and write (e.g. OOM, MISCONF). */
    private function writeRefusingRedis()
    {
        return new class {
            public $writes = 0;

            public function ping()
            {
                return true;
            }

            public function get($key)
            {
                throw new \RuntimeException('OOM command not allowed');
            }

            public function set($key, $value, $mode = null, $ttl = null)
            {
                $this->writes++;
                throw new \RuntimeException('OOM command not allowed');
            }

            public function del($key)
            {
                throw new \RuntimeException('OOM command not allowed');
            }
        };
    }

    private function useLocalRedis($fake): void
    {
        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => 6379]);
        Redis::shouldReceive('connection')->with('otp_local')->andReturn($fake);
    }

    // --------------------------------------------- page and buttons

    public function test_visitor_sees_the_landing_page_with_login_and_register_buttons()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Tingkatkan pemahaman keamanan pangan olahan', false)
            ->assertSee(url('login'), false)
            ->assertSee(url('register'), false)
            ->assertSee('Daftar Sekarang')
            ->assertDontSee('Ke Dashboard')
            ->assertSee(url('syarat-ketentuan'), false)
            ->assertSee(url('kebijakan-privasi'), false);
    }

    public function test_logged_in_user_stays_on_the_landing_page_with_a_dashboard_button()
    {
        $user = $this->user();

        $this->withSession(['id' => $user->id])
            ->get('/')
            ->assertOk()
            ->assertSee('Ke Dashboard')
            ->assertSee(url('dashboard'), false)
            ->assertDontSee('Daftar Sekarang')
            ->assertDontSee('Sudah punya akun? Masuk');
    }

    public function test_login_form_is_still_served_at_login()
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
    }

    public function test_route_names_point_to_the_right_pages()
    {
        $this->assertSame(url('/'), route('landing'));
        $this->assertSame(url('/login'), route('login'));
    }

    public function test_visiting_the_landing_page_still_schedules_the_daily_registration_purge()
    {
        Cache::forget(PendingRegistrationPurger::CACHE_KEY);

        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has(PendingRegistrationPurger::CACHE_KEY));
    }

    // --------------------------------------------- redirects to /login

    public function test_failed_login_returns_to_the_login_page_with_the_message()
    {
        $user = $this->user();

        $this->from('/login')
            ->post('/login', ['username' => $user->email, 'password' => 'Salah#123'])
            ->assertRedirect('/login')
            ->assertSessionHas('failed', 'Email/No WA dan Password tidak sesuai!');

        $this->get('/login')->assertSee('Email/No WA dan Password tidak sesuai!');
    }

    public function test_logout_goes_to_the_login_page()
    {
        $user = $this->user();

        $this->withSession(['id' => $user->id])->post('/logout')->assertRedirect('/login');
    }

    public function test_protected_page_without_session_goes_to_the_login_page()
    {
        $this->get('/get/device-wa')->assertRedirect('/login');
    }

    public function test_deactivated_account_sees_the_message_on_the_login_page()
    {
        $user = $this->user(['status' => 'Tidak Aktif']);

        $this->withSession(['id' => $user->id, 'role' => $user->role, 'session_version' => (int) $user->session_version])
            ->get('/get/device-wa')
            ->assertRedirect('/login');

        $this->get('/login')->assertSee('Akun Anda sudah tidak aktif');
    }

    // --------------------------------------------- statistics

    public function test_statistics_follow_the_agreed_definitions()
    {
        // Peserta aktif: only active, not deleted participants count.
        $existing = $this->existingActiveParticipants();
        $this->user();
        $this->user();
        $this->user(['status' => 'Pengajuan']);
        $this->user(['deleted_at' => now()]);
        $this->user(['role' => 'Admin']);
        $this->user(['role' => 'Super Admin']);

        // Pelatihan tersedia: published, not deleted, main courses only.
        $publishedOne = $this->course(['title' => 'Terbit Satu']);
        $publishedMany = $this->course(['title' => 'Terbit Banyak', 'type' => 'Many', 'order' => 2]);
        $draft = $this->course(['title' => 'Belum Terbit', 'published_at' => null]);
        $this->course(['title' => 'Terhapus', 'deleted_at' => now()]);
        $subOfPublished = $this->course(['title' => 'Sub A', 'course_id' => $publishedMany->id, 'published_at' => null]);
        $this->course(['title' => 'Sub Kosong', 'course_id' => $publishedMany->id, 'published_at' => null]);
        $deletedSub = $this->course(['title' => 'Sub Terhapus', 'course_id' => $publishedMany->id, 'deleted_at' => now()]);
        $subOfDraft = $this->course(['title' => 'Sub Draft', 'course_id' => $draft->id, 'published_at' => null]);

        // Bank soal (main + sub): courses above with at least one active question.
        $this->question($publishedOne);
        $this->question($publishedOne, ['label' => 'Soal kedua']);
        $this->question($subOfPublished);
        $this->question($publishedMany, ['deleted_at' => now()]);
        $this->question($deletedSub);
        $this->question($draft);
        $this->question($subOfDraft);

        $statistics = app(LandingStatistics::class)->get();

        $this->assertSame($existing + 2, $statistics['active_participants']);
        $this->assertSame(2, $statistics['published_courses']);
        $this->assertSame(2, $statistics['question_banks']);
        $this->assertSame(['Terbit Satu', 'Terbit Banyak'], array_column($statistics['featured_courses'], 'title'));
    }

    public function test_page_shows_figures_and_update_time_without_private_data()
    {
        $this->user(['name' => 'Peserta Rahasia Sekali']);
        $course = $this->course(['title' => 'HACCP Dasar', 'description' => '<p>Belajar <b>HACCP</b> &amp; GMP</p>', 'lesson_hours' => 8]);
        $this->question($course, ['label' => 'Pertanyaan kunci jawaban tersembunyi']);

        $this->get('/')
            ->assertOk()
            ->assertSee('HACCP Dasar')
            ->assertSee('Belajar HACCP &amp; GMP', false)
            ->assertSee('8 Jam Pelajaran')
            ->assertSee('Diperbarui:')
            ->assertSee('WIB')
            ->assertDontSee('Peserta Rahasia Sekali')
            ->assertDontSee('Pertanyaan kunci jawaban tersembunyi');
    }

    public function test_course_titles_are_escaped()
    {
        $this->course(['title' => '<script>alert(1)</script>']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_database_failure_shows_not_available_and_is_not_cached()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        Schema::rename('questions', 'questions_unavailable');

        $this->get('/')
            ->assertOk()
            ->assertSee('Belum tersedia')
            ->assertDontSee('Diperbarui:');

        $this->assertSame([], array_values(array_filter($redis->commands, fn ($command) => $command[0] === 'set')));
    }

    public function test_figures_are_cached_in_redis_for_sixty_minutes()
    {
        $redis = $this->fakeRedis();
        $this->useLocalRedis($redis);
        $existing = $this->existingActiveParticipants();
        $this->user();

        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);

        $writes = array_values(array_filter($redis->commands, fn ($command) => $command[0] === 'set'));
        $this->assertCount(1, $writes);
        $this->assertSame(['EX', AppSettingCache::TTL], [$writes[0][2], $writes[0][3]]);
        $this->assertSame(3600, AppSettingCache::TTL);

        // A new participant appears only after the cache expires.
        $this->user();
        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);

        $redis->data = [];
        $this->assertSame($existing + 2, app(LandingStatistics::class)->get()['active_participants']);
    }

    // --------------------------------------------- Redis unavailable: local fallback

    public function test_without_redis_the_figures_are_kept_in_the_local_cache_for_five_minutes()
    {
        $existing = $this->existingActiveParticipants();
        $this->user();

        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);
        $this->assertIsArray(Cache::store(config('cache.landing_fallback_store'))->get(LandingStatistics::FALLBACK_KEY));
        $this->assertSame(300, LandingStatistics::FALLBACK_TTL);

        // Served from the local cache: the database is not queried again.
        $this->user();
        DB::enableQueryLog();
        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_local_cache_is_checked_before_redis_is_pinged()
    {
        Cache::store(config('cache.landing_fallback_store'))->put(LandingStatistics::FALLBACK_KEY, [
            'active_participants' => 7,
            'published_courses' => 3,
            'question_banks' => 5,
            'featured_courses' => [],
            'generated_at' => now()->toIso8601String(),
        ], LandingStatistics::FALLBACK_TTL);

        config(['database.redis.otp_local.host' => 'redis', 'database.redis.otp_local.port' => 6379]);
        Redis::shouldReceive('connection')->never();

        $this->assertSame(7, app(LandingStatistics::class)->get()['active_participants']);
    }

    public function test_with_redis_available_the_local_cache_is_not_written()
    {
        $this->useLocalRedis($this->fakeRedis());

        app(LandingStatistics::class)->get();

        $this->assertNull(Cache::store(config('cache.landing_fallback_store'))->get(LandingStatistics::FALLBACK_KEY));
    }

    // --------------------------------------------- rate limit

    public function test_landing_page_is_rate_limited_per_ip()
    {
        config(['rate_limit.landing_per_minute' => 3]);

        for ($visit = 1; $visit <= 3; $visit++) {
            $this->get('/')->assertOk();
        }

        $this->get('/')->assertStatus(429);
        $this->get('/login')->assertOk();
    }

    // --------------------------------------------- content and markup

    public function test_course_cover_falls_back_to_the_default_image()
    {
        $this->course(['title' => 'Bersampul', 'image' => 'course/hilang.png']);

        $this->get('/')
            ->assertOk()
            ->assertSee('src="'.url('storage/course/hilang.png').'"', false)
            ->assertSee('data-fallback-src="'.asset('img/default_image.png').'"', false);
    }

    public function test_faq_describes_email_verification_as_depending_on_the_email_service()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('verifikasi email bila layanan email sedang aktif')
            ->assertDontSee('bila email tersedia');
    }

    public function test_menu_collapses_only_when_javascript_is_available()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee("document.documentElement.classList.add('landing-js')", false)
            ->assertSee('aria-expanded="false"', false);
    }

    // --------------------------------------------- Redis answers PING but refuses writes

    public function test_settings_cache_reports_whether_the_entry_was_stored()
    {
        // A new instance each time: the answering connection is memoized per instance.
        $this->assertFalse((new AppSettingCache())->put('contoh', ['a' => 1]), 'no Redis configured');

        $this->useLocalRedis($this->fakeRedis());
        $this->assertTrue((new AppSettingCache())->put('contoh', ['a' => 1]));
    }

    public function test_settings_cache_put_is_false_when_redis_refuses_the_write()
    {
        $this->useLocalRedis($this->writeRefusingRedis());

        $this->assertFalse((new AppSettingCache())->put('contoh', ['a' => 1]));
    }

    public function test_when_redis_refuses_writes_the_local_cache_protects_the_database()
    {
        $redis = $this->writeRefusingRedis();
        $this->useLocalRedis($redis);
        $existing = $this->existingActiveParticipants();
        $this->user();

        // First visit: Redis refuses the write, so the figures go to the local cache.
        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);
        $this->assertSame(1, $redis->writes);
        $this->assertIsArray(Cache::store(config('cache.landing_fallback_store'))->get(LandingStatistics::FALLBACK_KEY));

        // Next visits are served locally: no statistics queries, no new Redis writes.
        DB::enableQueryLog();
        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);
        $this->assertSame($existing + 1, app(LandingStatistics::class)->get()['active_participants']);
        $this->assertSame([], DB::getQueryLog());
        $this->assertSame(1, $redis->writes);
    }
}
