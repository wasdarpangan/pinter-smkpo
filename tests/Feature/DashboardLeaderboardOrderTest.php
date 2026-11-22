<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Order of the "Peserta terbaik" leaderboard (participant and admin dashboard).
 * PostgreSQL sorts NULL first on DESC, so a row without a post-test score used to
 * take rank 1. Rows with a score must come first (highest first, equal scores by
 * earliest feedback), rows without a score only fill the remaining slots.
 *
 * The dashboard uses PostgreSQL-only SQL, so this test only runs on pgsql.
 */
class DashboardLeaderboardOrderTest extends TestCase
{
    use RefreshDatabase;

    private const TABS = ['dsb-rank-today', 'dsb-rank-week', 'dsb-rank-month'];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Dashboard queries need PostgreSQL.');
        }

        config(['app.env' => 'local']);
    }

    private function user(string $name, string $role = 'Peserta'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function finished(Course $course, string $name, ?float $score, $minutesAgo): CourseUser
    {
        return CourseUser::forceCreate([
            'course_id' => $course->id,
            'user_id' => $this->user($name)->id,
            'status' => 'Selesai',
            'score_post' => $score,
            'feedback_at' => match (true) {
                is_null($minutesAgo) => null,
                $minutesAgo instanceof \DateTimeInterface => $minutesAgo,
                default => now()->subMinutes($minutesAgo),
            },
        ]);
    }

    /**
     * The rows are a few minutes old. In the first minutes of a month some of them
     * belong to last month, so "Bulan ini" is only checked when they cannot.
     */
    private function tabsToCheck(): array
    {
        return now()->subMinutes(15)->format('Y-m') === now()->format('Y-m')
            ? self::TABS
            : array_values(array_diff(self::TABS, ['dsb-rank-month']));
    }

    private function seedLeaderboard(): void
    {
        $course = Course::forceCreate(['title' => 'Cara Produksi Pangan Olahan yang Baik', 'type' => 'One', 'order' => 1, 'published_at' => now()]);

        // All feedback a few minutes ago, so every row is in all three tabs.
        $this->finished($course, 'Tanpa Nilai Awal', null, 10);
        $this->finished($course, 'Tanpa Nilai Akhir', null, 9);
        // Created first but gave feedback later: the feedback time decides, not the row.
        $this->finished($course, 'Nilai 88 Akhir', 88, 5);
        $this->finished($course, 'Nilai 88 Awal', 88, 8);
        $this->finished($course, 'Nilai 95', 95, 4);
        $this->finished($course, 'Nilai 70', 70, 1);
        // Not on the leaderboard (no feedback yet): selection rule unchanged.
        $this->finished($course, 'Belum Feedback', 100, null);
    }

    private function dashboardHtml(User $user, string $role): string
    {
        $response = $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $role,
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ])->get('/dashboard');

        $response->assertOk();

        return $response->getContent();
    }

    /** @return array<int, array{0: string, 1: string, 2: string}> rank, name, score per row of one tab */
    private function tabRows(string $html, string $tab): array
    {
        $this->assertSame(1, preg_match('#<div class="tab-pane[^"]*" id="'.$tab.'".*?</ol>#s', $html, $pane), "Tab $tab not found");
        preg_match_all('#dsb-rank__no[^"]*">(\d+)</span>.*?dsb-rank__name">([^<]*)</div>.*?dsb-rank__score"[^>]*>\s*([^<]*?)\s*</span>#s', $pane[0], $m, PREG_SET_ORDER);

        return array_map(fn ($row) => [$row[1], $row[2], $row[3]], $m);
    }

    public static function roles(): array
    {
        return [
            'participant dashboard' => ['Peserta'],
            'admin dashboard' => ['Admin'],
        ];
    }

    /** @dataProvider roles */
    #[\PHPUnit\Framework\Attributes\DataProvider('roles')]
    public function test_rows_without_score_come_after_scored_rows_in_every_tab(string $role): void
    {
        $this->seedLeaderboard();
        $viewer = $this->user('Pengguna '.$role, $role);

        $html = $this->dashboardHtml($viewer, $role);

        $expected = [
            ['1', 'Nilai 95', '95'],
            // Equal score: earlier feedback first.
            ['2', 'Nilai 88 Awal', '88'],
            ['3', 'Nilai 88 Akhir', '88'],
            ['4', 'Nilai 70', '70'],
            // Rows without a score only fill the last free slot, still ranked, shown as "-".
            ['5', 'Tanpa Nilai Awal', '-'],
        ];
        foreach ($this->tabsToCheck() as $tab) {
            $this->assertSame($expected, $this->tabRows($html, $tab), "Order in $tab");
        }
    }

    public function test_only_rows_without_score_are_still_listed(): void
    {
        $course = Course::forceCreate(['title' => 'Registrasi Pangan Olahan', 'type' => 'One', 'order' => 1, 'published_at' => now()]);
        $this->finished($course, 'Kosong Kedua', null, 3);
        $this->finished($course, 'Kosong Pertama', null, 6);
        $viewer = $this->user('Pengguna Peserta');

        $html = $this->dashboardHtml($viewer, 'Peserta');

        foreach ($this->tabsToCheck() as $tab) {
            $this->assertSame([['1', 'Kosong Pertama', '-'], ['2', 'Kosong Kedua', '-']], $this->tabRows($html, $tab), "Order in $tab");
        }
    }

    public function test_equal_score_and_feedback_time_falls_back_to_id_and_zero_counts_as_a_score(): void
    {
        $course = Course::forceCreate(['title' => 'Label dan Iklan Pangan', 'type' => 'One', 'order' => 1, 'published_at' => now()]);
        $at = now()->subMinutes(4)->startOfSecond();
        // Three rows, so a heap order that happens to match the id order is unlikely.
        $same = collect(['Sama A', 'Sama B', 'Sama C'])->map(fn ($name) => $this->finished($course, $name, 90, $at));
        $this->finished($course, 'Kosong', null, 9);
        $this->finished($course, 'Nol', 0, 2);
        $viewer = $this->user('Pengguna Peserta');

        $html = $this->dashboardHtml($viewer, 'Peserta');

        // Same score and same feedback time: lowest id first (PostgreSQL uuid order = hex order).
        $byId = $same->sortBy(fn ($row) => (string) $row->id, SORT_STRING)->values();
        $expected = $byId->map(fn ($row, $i) => [(string) ($i + 1), $row->user->name, '90'])->all();
        $expected[] = ['4', 'Nol', '0'];
        $expected[] = ['5', 'Kosong', '-'];
        foreach ($this->tabsToCheck() as $tab) {
            $this->assertSame($expected, $this->tabRows($html, $tab), "Order in $tab");
        }
        // Same result on a second request.
        $this->assertSame($this->tabRows($html, 'dsb-rank-today'), $this->tabRows($this->dashboardHtml($viewer, 'Peserta'), 'dsb-rank-today'));
    }
}
