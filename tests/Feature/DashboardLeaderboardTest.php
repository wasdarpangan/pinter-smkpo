<?php

namespace Tests\Feature;

use App\Models\CourseUser;
use App\Models\User;
use Tests\TestCase;

/**
 * Leaderboard partial of the participant dashboard. A row whose user no longer
 * exists must not borrow the logged-in user's photo (getProfilePhotoPath(null)
 * falls back to the session user).
 */
class DashboardLeaderboardTest extends TestCase
{
    private function row(?User $user, $score): CourseUser
    {
        $row = new CourseUser(['score_post' => $score]);
        $row->setRelation('user', $user);
        $row->setRelation('course', null);

        return $row;
    }

    private function render(array $rows): string
    {
        return view('partials.dashboard.leaderboard', [
            'items' => collect($rows),
            'empty' => 'Belum ada peserta.',
        ])->render();
    }

    public function test_row_without_user_shows_placeholder_not_session_photo(): void
    {
        session(['name' => 'Pengguna Sesi', 'profile_photo_path' => null]);

        $html = $this->render([$this->row(null, 90)]);

        $this->assertStringNotContainsString('Pengguna Sesi', $html);
        $this->assertStringContainsString('dsb-rank__avatar--empty', $html);
        $this->assertStringContainsString('dsb-rank__name">-</div>', $html);
        $this->assertStringContainsString('90', $html);
    }

    public function test_row_with_user_shows_that_users_avatar(): void
    {
        session(['name' => 'Pengguna Sesi', 'profile_photo_path' => null]);
        $user = new User(['name' => 'Andi Pratama']);

        $html = $this->render([$this->row($user, 98.5)]);

        $this->assertStringContainsString('name=Andi Pratama', $html);
        $this->assertStringNotContainsString('Pengguna Sesi', $html);
        $this->assertStringNotContainsString('dsb-rank__avatar--empty', $html);
        $this->assertStringContainsString('98,5', $html);
        $this->assertStringContainsString('dsb-rank__no--1', $html);
    }

    public function test_empty_list_shows_empty_state(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('Belum ada peserta.', $html);
        $this->assertStringNotContainsString('dsb-rank__item', $html);
    }

    public static function relativeTimes(): array
    {
        return [
            'just now' => ['2026-11-17 10:00:00', '2026-11-17 10:00:30', 'Baru saja'],
            'future (clock skew)' => ['2026-11-17 10:05:00', '2026-11-17 10:00:00', 'Baru saja'],
            'minutes' => ['2026-11-17 09:15:00', '2026-11-17 10:00:00', '45 menit lalu'],
            'hours' => ['2026-11-16 12:00:00', '2026-11-17 10:00:00', '22 jam lalu'],
            'just under 24 hours' => ['2026-11-16 10:00:01', '2026-11-17 10:00:00', '23 jam lalu'],
            '24 hours' => ['2026-11-16 10:00:00', '2026-11-17 10:00:00', '1 hari lalu'],
            'just under 48 hours' => ['2026-11-15 10:00:01', '2026-11-17 10:00:00', '1 hari lalu'],
            '48 hours: date' => ['2026-11-15 10:00:00', '2026-11-17 10:00:00', '15 Nov 2026'],
            'older: date' => ['2026-08-03 08:00:00', '2026-11-17 10:00:00', '3 Agt 2026'],
        ];
    }

    /** @dataProvider relativeTimes */
    #[\PHPUnit\Framework\Attributes\DataProvider('relativeTimes')]
    public function test_short_relative_time(string $time, string $now, string $expected): void
    {
        $this->assertSame($expected, shortRelativeTime($time, $now));
    }

    public function test_row_shows_when_feedback_was_given(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-17 10:00:00'));
        $recent = $this->row(new User(['name' => 'Andi Pratama']), 90);
        $recent->feedback_at = '2026-11-17 07:10:00';
        $old = $this->row(new User(['name' => 'Siti Nurhaliza']), 80);
        $old->feedback_at = '2026-11-12 08:30:00';
        $none = $this->row(new User(['name' => 'Dewi Lestari']), 70);

        $html = $this->render([$recent, $old, $none]);

        $this->assertStringContainsString('title="Feedback 17 November 2026 07:10 WIB">2 jam lalu</time>', $html);
        $this->assertStringContainsString('title="Feedback 12 November 2026 08:30 WIB">12 Nov 2026</time>', $html);
        $this->assertSame(2, substr_count($html, 'dsb-rank__time'));
    }
}
