<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use App\Models\User;
use App\Services\Learning\LearningGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * LearningGate::progressMany() (Pelatihan Saya) must return exactly what
 * progress() returns per enrolment, with a number of queries that does not
 * grow with the number of cards or sub-courses.
 */
class LearningProgressManyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['status' => 'Aktif', 'role' => 'Peserta', 'phone_number' => '08'.random_int(1000000000, 9999999999)])->fresh();
    }

    private function course(string $title, string $type = 'One', ?string $parent = null): Course
    {
        return Course::forceCreate(['title' => $title, 'type' => $type, 'course_id' => $parent, 'order' => 1, 'published_at' => $parent ? null : now()]);
    }

    private function contents(Course $course, int $count): array
    {
        return array_map(fn ($i) => Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi '.$i, 'type' => 'Link', 'link' => 'https://example.test', 'order' => $i]), range(1, $count));
    }

    private function enrol(Course $course, ?string $parent = null, array $attributes = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge(['course_id' => $course->id, 'user_id' => $this->user->id, 'course_user_id' => $parent, 'status' => 'Pembelajaran'], $attributes));
    }

    /** Opens the contents of a lecture: $done of them finished, $deleted of them soft-deleted. */
    private function open(CourseUser $lecture, array $contents, int $done, int $deleted = 0): void
    {
        foreach ($contents as $i => $content) {
            CourseUserContent::forceCreate([
                'course_user_id' => $lecture->id, 'content_id' => $content->id, 'title' => $content->title, 'order' => $i, 'type' => 'Link',
                'is_done' => $i < $done, 'deleted_at' => $i >= count($contents) - $deleted ? now() : null,
            ]);
        }
    }

    public function test_same_numbers_as_progress(): void
    {
        // One, opened: 2 of 5 done, 1 row deleted.
        $one = $this->course('Satu');
        $oneCu = $this->enrol($one);
        $this->open($oneCu, $this->contents($one, 5), 2, 1);

        // One, not opened yet: total from the course setup.
        $fresh = $this->course('Belum dibuka');
        $this->contents($fresh, 4);
        $this->enrol($fresh, null, ['status' => null]);

        // Many: an opened sub-course, a not opened one, a deleted sub-course row, an opened one whose rows are all deleted.
        $many = $this->course('Banyak', 'Many');
        $manyCu = $this->enrol($many);
        $a = $this->course('Sub A', 'One', $many->id);
        $this->open($this->enrol($a, $manyCu->id), $this->contents($a, 3), 3);
        $b = $this->course('Sub B', 'One', $many->id);
        $this->contents($b, 6);
        $this->enrol($b, $manyCu->id, ['status' => 'Belum Aktif']);
        $c = $this->course('Sub C', 'One', $many->id);
        $this->contents($c, 2);
        $this->enrol($c, $manyCu->id, ['deleted_at' => now()]);
        $d = $this->course('Sub D', 'One', $many->id);
        $this->open($this->enrol($d, $manyCu->id), $this->contents($d, 2), 0, 2);

        // Many without sub-course rows.
        $this->enrol($this->course('Banyak kosong', 'Many'));

        $gate = app(LearningGate::class);
        $enrolments = CourseUser::with('course')->whereNull('course_user_id')->get();
        $batch = $gate->progressMany($enrolments);

        $this->assertCount(4, $batch);
        foreach ($enrolments as $cu) {
            $this->assertSame($gate->progress($cu), $batch[$cu->id], $cu->course->title);
        }
        $this->assertSame(['done' => 2, 'total' => 4, 'percent' => 50], $batch[$oneCu->id]);
        $this->assertSame(['done' => 3, 'total' => 9, 'percent' => 33], $batch[$manyCu->id]);
        $this->assertSame([], $gate->progressMany([]));
    }

    public function test_my_course_page_query_count_does_not_grow_with_sub_courses(): void
    {
        $counts = [];
        $queries = 0;
        DB::listen(function () use (&$queries) { $queries++; });
        foreach ([2, 6] as $subs) {
            CourseUser::query()->delete();
            foreach (range(1, 10) as $i) {
                $many = $this->course("Pelatihan $subs-$i", 'Many');
                $cu = $this->enrol($many);
                foreach (range(1, $subs) as $s) {
                    $sub = $this->course("Sub $s", 'One', $many->id);
                    $lecture = $this->enrol($sub, $cu->id);
                    $contents = $this->contents($sub, 2);
                    if ($s % 2) {
                        $this->open($lecture, $contents, 1);
                    }
                }
            }

            $queries = 0;
            $this->actingAs($this->user)->withSession([
                'id' => $this->user->id, 'name' => $this->user->name, 'role' => 'Peserta',
                'type_user' => $this->user->type, 'session_version' => (int) $this->user->session_version,
            ])->get('/mycourse/index')->assertOk()->assertSee(((int) ceil($subs / 2)).' dari '.(2 * $subs).' materi selesai', false);
            $counts[$subs] = $queries;
        }

        $this->assertSame($counts[2], $counts[6], 'Queries grow with the number of sub-courses');
        $this->assertLessThanOrEqual(15, $counts[6]);
    }
}
