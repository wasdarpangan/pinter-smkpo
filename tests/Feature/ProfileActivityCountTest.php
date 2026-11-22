<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Profile cards "Ulasan Pelatihan" and "Komentar Pelatihan": real counts of the
 * participant's own reviews and comments (display only).
 */
class ProfileActivityCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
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

    private function profile(User $user): string
    {
        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ])->get('/profile/index')->assertOk()->getContent();
    }

    private function card(string $html, string $label): ?string
    {
        return preg_match('#<dt>'.preg_quote($label, '#').'</dt><dd>(\d+)</dd>#', $html, $m) ? $m[1] : null;
    }

    public function test_cards_count_only_the_participants_own_reviews_and_comments()
    {
        $user = $this->participant();
        $other = $this->participant();

        $a = Course::forceCreate(['title' => 'Kursus A', 'type' => 'Many', 'order' => 1, 'published_at' => now()]);
        $b = Course::forceCreate(['title' => 'Kursus B', 'type' => 'One', 'order' => 2, 'published_at' => now()]);
        $gone = Course::forceCreate(['title' => 'Kursus Terhapus', 'type' => 'One', 'order' => 3, 'deleted_at' => now()]);
        $sub = Course::forceCreate(['title' => 'Sub A', 'course_id' => $a->id, 'order' => 1]);

        // Counted: two reviews on main enrolments.
        $main = CourseUser::forceCreate(['course_id' => $a->id, 'user_id' => $user->id, 'status' => 'Selesai', 'feedback' => 'Bagus', 'rating' => 5]);
        CourseUser::forceCreate(['course_id' => $b->id, 'user_id' => $user->id, 'status' => 'Selesai', 'feedback' => 'Baik', 'rating' => 4]);
        // Not counted: sub enrolment, no feedback, deleted enrolment, deleted course, another participant.
        CourseUser::forceCreate(['course_id' => $sub->id, 'user_id' => $user->id, 'course_user_id' => $main->id, 'feedback' => 'Sub']);
        CourseUser::forceCreate(['course_id' => $b->id, 'user_id' => $user->id, 'status' => 'Pembelajaran']);
        CourseUser::forceCreate(['course_id' => $b->id, 'user_id' => $user->id, 'feedback' => 'Lama', 'deleted_at' => now()]);
        CourseUser::forceCreate(['course_id' => $gone->id, 'user_id' => $user->id, 'feedback' => 'Hilang']);
        CourseUser::forceCreate(['course_id' => $a->id, 'user_id' => $other->id, 'feedback' => 'Orang lain']);

        // Counted: three comments. Not counted: deleted comment, deleted course, another participant.
        foreach ([$a, $a, $b] as $course) {
            CourseUserComment::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'comment' => 'Halo']);
        }
        CourseUserComment::forceCreate(['course_id' => $a->id, 'user_id' => $user->id, 'comment' => 'Dihapus', 'deleted_at' => now()]);
        CourseUserComment::forceCreate(['course_id' => $gone->id, 'user_id' => $user->id, 'comment' => 'Hilang']);
        CourseUserComment::forceCreate(['course_id' => $a->id, 'user_id' => $other->id, 'comment' => 'Orang lain']);

        $html = $this->profile($user);

        $this->assertSame('2', $this->card($html, 'Ulasan Pelatihan'));
        $this->assertSame('3', $this->card($html, 'Komentar Pelatihan'));
        $this->assertStringContainsString('2 ulasan pelatihan', $html);
        $this->assertStringContainsString('3 komentar pelatihan', $html);
    }

    public function test_cards_show_zero_and_an_empty_state_without_activity()
    {
        $html = $this->profile($this->participant());

        $this->assertSame('0', $this->card($html, 'Ulasan Pelatihan'));
        $this->assertSame('0', $this->card($html, 'Komentar Pelatihan'));
        $this->assertStringContainsString('Belum ada ulasan', $html);
        $this->assertStringContainsString('Belum ada komentar', $html);
    }
}
