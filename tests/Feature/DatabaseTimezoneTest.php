<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The application writes timestamps in app.timezone (WIB) into "timestamp without
 * time zone" columns. SQL now()/DATE_PART must use the same zone, whatever the
 * PostgreSQL server default is (often UTC). Only runs on pgsql.
 */
class DatabaseTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Needs PostgreSQL.');
        }

        config(['app.env' => 'local']);
    }

    public function test_session_time_zone_follows_the_application(): void
    {
        $this->assertSame(config('app.timezone'), DB::selectOne('show timezone')->TimeZone);

        // SQL now() and PHP now() give the same wall-clock time (within a minute).
        $sqlNow = DB::selectOne("select to_char(now()::timestamp, 'YYYY-MM-DD HH24:MI') as t")->t;
        $this->assertLessThanOrEqual(60, abs(strtotime($sqlNow) - strtotime(now()->format('Y-m-d H:i'))));
    }

    public function test_dashboard_new_course_count_matches_the_new_label(): void
    {
        // Created 4 days 3 hours ago (WIB): not "new" for the "Baru" label (≤ 3 days).
        // With the database session in UTC, DATE_PART saw 3 days 20 hours and counted it.
        Course::forceCreate([
            'title' => 'Pelatihan Lama',
            'order' => 1,
            'published_at' => now()->subDays(5),
            'created_at' => now()->subDays(4)->subHours(3),
        ]);

        $user = User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();

        $html = $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => 'Peserta',
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ])->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#Pembelajaran tersedia</span>\s*<span class="dsb-stat__value">1</span>\s*</div>#', $html);
        $this->assertStringNotContainsString('dsb-chip--new', $html);
    }
}
