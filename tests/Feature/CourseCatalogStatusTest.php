<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Catalog cards (course/list): the Terdaftar/Selesai badge and the Lanjutkan button
 * follow the participant's own active main enrolment only.
 */
class CourseCatalogStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function user(): User
    {
        return User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function course(string $title, int $order): Course
    {
        // Created more than 3 days ago, so no "Baru" chip gets in the way.
        $course = Course::forceCreate(['title' => $title, 'type' => 'One', 'order' => $order, 'published_at' => now()]);
        $course->forceFill(['created_at' => now()->subDays(10)])->save();

        return $course;
    }

    /** @return array<string, string> card HTML per course title */
    private function cards(User $user): array
    {
        $html = $this->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ])->get('/course/list')->assertOk()->getContent();

        preg_match_all('#<article class="mc-card">(.*?)</article>#s', $html, $m);
        $cards = [];
        foreach ($m[1] as $card) {
            preg_match('#class="dsb-course__title"><a [^>]*>([^<]+)</a>#', $card, $t);
            $cards[trim($t[1])] = $card;
        }

        return $cards;
    }

    public function test_deleted_enrolments_do_not_drive_the_card_status()
    {
        $user = $this->user();
        $other = $this->user();

        $mixed = $this->course('Kursus Campuran', 1);
        $deletedOnly = $this->course('Kursus Terhapus', 2);
        $active = $this->course('Kursus Aktif', 3);
        $others = $this->course('Kursus Orang Lain', 4);
        $subOnly = $this->course('Kursus Sub', 5);

        // Deleted history (newer, Selesai) next to an active enrolment (older, Pembelajaran):
        // the card follows the active one.
        CourseUser::forceCreate(['course_id' => $mixed->id, 'user_id' => $user->id, 'status' => 'Pembelajaran', 'created_at' => now()->subDays(5)]);
        CourseUser::forceCreate(['course_id' => $mixed->id, 'user_id' => $user->id, 'status' => 'Selesai', 'certificate_number' => 'X/1', 'created_at' => now()->subDay(), 'deleted_at' => now()]);
        // Only a deleted enrolment: not enrolled.
        CourseUser::forceCreate(['course_id' => $deletedOnly->id, 'user_id' => $user->id, 'status' => 'Selesai', 'deleted_at' => now()]);
        CourseUser::forceCreate(['course_id' => $active->id, 'user_id' => $user->id, 'status' => 'Selesai', 'certificate_number' => 'X/2']);
        CourseUser::forceCreate(['course_id' => $others->id, 'user_id' => $other->id, 'status' => 'Selesai']);
        // A sub enrolment pointing at the course id is not a main enrolment.
        $parent = CourseUser::forceCreate(['course_id' => $active->id, 'user_id' => $user->id, 'status' => 'Pembelajaran', 'created_at' => now()->subDays(20)]);
        CourseUser::forceCreate(['course_id' => $subOnly->id, 'user_id' => $user->id, 'course_user_id' => $parent->id, 'status' => 'Pembelajaran']);

        $cards = $this->cards($user);

        $this->assertStringContainsString('>Terdaftar</span>', $cards['Kursus Campuran']);
        $this->assertStringNotContainsString('>Selesai</span>', $cards['Kursus Campuran']);
        $this->assertStringContainsString('>Lanjutkan</a>', $cards['Kursus Campuran']);

        foreach (['Kursus Terhapus', 'Kursus Orang Lain', 'Kursus Sub'] as $title) {
            $this->assertStringNotContainsString('>Terdaftar</span>', $cards[$title], $title);
            $this->assertStringNotContainsString('>Selesai</span>', $cards[$title], $title);
            $this->assertStringContainsString('>Detail</a>', $cards[$title], $title);
        }

        // Two active main enrolments: the newest one (Selesai) wins.
        $this->assertStringContainsString('>Selesai</span>', $cards['Kursus Aktif']);
        $this->assertStringContainsString('>Lihat hasil</a>', $cards['Kursus Aktif']);
    }
}
