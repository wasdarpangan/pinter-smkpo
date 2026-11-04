<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Learning materials cannot be skipped: contents in order, sub-courses in order
 * with their quiz, Post Test only after every material; "done" per type of
 * content; materials are private files served only to their participant.
 */
class LearningSequenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Storage::fake('local');
        Storage::fake('public');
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
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    /** Course with contents of the given types, in that order. */
    private function course(array $types, string $type = 'One', array $attributes = []): Course
    {
        $course = Course::forceCreate(array_merge(['title' => 'Kursus '.uniqid(), 'type' => $type, 'order' => 1], $attributes));
        foreach ($types as $i => $contentType) {
            $file = in_array($contentType, ['iframe'], true) ? null : 'course/content/'.$course->id.'-'.$i.'.bin';
            if ($file) {
                Storage::disk('local')->put($file, '%PDF-1.4 materi '.$i);
            }
            Content::forceCreate([
                'course_id' => $course->id,
                'title' => 'Materi '.($i + 1),
                'description' => 'Deskripsi',
                'order' => $i + 1,
                'type' => $contentType,
                'file' => $file,
                'duration_iframe' => $contentType === 'iframe' ? 120 : null,
                'link' => $contentType === 'iframe' ? 'https://www.youtube.com/embed/abc' : null,
            ]);
        }
        Quiz::forceCreate(['course_id' => $course->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 1]);

        return $course;
    }

    private function enrol(Course $course, User $user, string $status = 'Selesai Pre Test'): CourseUser
    {
        return CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => $status]);
    }

    /** Multi-part course: sub-courses (each with the given content types) below one enrolment. */
    private function manyCourse(User $user, array $subs, string $status = 'Selesai Pre Test'): array
    {
        $parent = Course::forceCreate(['title' => 'Kursus Induk', 'type' => 'Many', 'order' => 1]);
        Quiz::forceCreate(['course_id' => $parent->id, 'title' => 'Post', 'category' => 'Post Test', 'duration' => 600, 'score_min' => 70, 'total_soal' => 1]);
        $cu = $this->enrol($parent, $user, $status);
        $lectures = [];
        foreach ($subs as $i => $sub) {
            $course = $this->course($sub['types'], 'One', ['course_id' => $parent->id]);
            $lectures[] = CourseUser::forceCreate([
                'course_id' => $course->id,
                'course_user_id' => $cu->id,
                'course_order' => $i + 1,
                'has_quiz' => $sub['quiz'] ?? false,
                'status' => $sub['status'] ?? 'Belum Aktif',
            ]);
        }

        return [$cu, $lectures];
    }

    private function rows(CourseUser $lecture)
    {
        return CourseUserContent::where('course_user_id', $lecture->id)->orderBy('order')->get();
    }

    private function learnUrl(CourseUser $cu, ?CourseUserContent $item = null, ?CourseUser $lecture = null): string
    {
        return '/mycourse/learn?id='.$cu->id.($lecture ? '&lecture_id='.$lecture->id : '').($item ? '&cuc_id='.$item->id : '');
    }

    // ------------------------------------------------ order of contents

    public function test_a_later_content_cannot_be_opened_through_the_url()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        [$first, $second, $third] = $this->rows($cu)->all();

        $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $first->id])->assertRedirect();

        $this->as($user)->get($this->learnUrl($cu, $third))
            ->assertRedirect(url($this->learnUrl($cu, $second)))
            ->assertSessionHas('failed', 'Selesaikan materi sebelumnya terlebih dahulu.');
        $this->assertFalse((bool) $third->fresh()->is_view);
    }

    public function test_marking_a_document_done_moves_on_to_the_next_content()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk()
            ->assertSee('Tandai selesai')
            ->assertSee('0 dari 2 materi selesai');
        [$first, $second] = $this->rows($cu)->all();

        $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $first->id])
            ->assertRedirect(url($this->learnUrl($cu, $second)));

        $this->assertTrue($first->fresh()->is_done);
        $this->as($user)->get($this->learnUrl($cu, $second))->assertOk()
            ->assertSee('1 dari 2 materi selesai')
            ->assertSee('Materi Sebelumnya');
    }

    public function test_content_done_needs_post()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();

        $this->as($user)->get('/mycourse/content_done?cuc_id='.$this->rows($cu)->first()->id)->assertStatus(405);
    }

    public function test_an_iframe_is_done_only_after_its_duration()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['iframe']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk()->assertSee('Materi Selanjutnya aktif dalam');
        $item = $this->rows($cu)->first();

        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $item->id])
            ->assertStatus(422)
            ->assertJson(['done' => false]);
        $this->assertFalse($item->fresh()->is_done);

        $item->forceFill(['is_view_at' => now()->subSeconds(130)])->save();
        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $item->id])->assertOk()->assertJson(['done' => true]);
        $this->assertTrue($item->fresh()->is_done);
    }

    public function test_a_video_is_marked_done_by_the_player()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['video', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk()->assertSee('Tonton video hingga minimal 90%');
        [$video, $next] = $this->rows($cu)->all();

        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $video->id])->assertOk()->assertJson(['done' => true]);
        $this->as($user)->get($this->learnUrl($cu, $next))->assertOk();
    }

    public function test_a_content_not_opened_yet_cannot_be_marked_done()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        $second = $this->rows($cu)->last();

        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $second->id])->assertStatus(422);
        $this->assertFalse($second->fresh()->is_done);
    }

    public function test_another_participant_cannot_mark_a_content_done()
    {
        $owner = $this->user();
        $cu = $this->enrol($this->course(['pdf']), $owner);
        $this->as($owner)->get($this->learnUrl($cu))->assertOk();

        $this->as($this->user())->post('/mycourse/content_done', ['cuc_id' => $this->rows($cu)->first()->id])->assertForbidden();
    }

    public function test_contents_done_can_be_opened_again()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        [$first] = $this->rows($cu)->all();
        $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $first->id]);

        $this->as($user)->get($this->learnUrl($cu, $first))->assertOk()->assertSee('Materi ini sudah selesai.');
    }

    public function test_a_course_without_contents_does_not_fail()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course([]), $user);

        $this->as($user)->get($this->learnUrl($cu))->assertOk()->assertSee('Materi untuk pembelajaran ini belum tersedia.');
    }

    public function test_contents_opened_before_the_release_count_as_done()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        [$first, $second, $third] = $this->rows($cu)->all();
        $second->forceFill(['is_view' => true, 'is_view_at' => '2026-10-01 08:00:00'])->save();

        // Re-run the migration on the existing rows: opened (is_view) means done.
        $migration = require database_path('migrations/2026_11_12_000100_add_is_done_to_course_user_contents_table.php');
        $migration->down();
        $migration->up();

        $this->assertTrue($first->fresh()->is_done);
        $this->assertTrue($second->fresh()->is_done);
        $this->assertFalse($third->fresh()->is_done);
        $this->as($user)->get($this->learnUrl($cu, $third))->assertOk();
    }

    // ---------------------------------------------------------- Post Test

    public function test_the_post_test_waits_for_every_content_of_a_single_course()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf']), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();

        $this->as($user)->get('/mycourse/post?id='.$cu->id)
            ->assertRedirect(url('/mycourse/learn?id='.$cu->id))
            ->assertSessionHas('failed');
        $this->assertSame('Pembelajaran', $cu->fresh()->status);
    }

    public function test_the_post_test_waits_for_every_sub_course()
    {
        $user = $this->user();
        [$cu] = $this->manyCourse($user, [['types' => ['pdf']], ['types' => ['pdf']]], 'Pembelajaran');

        $this->as($user)->get('/mycourse/post?id='.$cu->id)->assertRedirect(url('/mycourse/learn?id='.$cu->id));
        $this->assertSame('Pembelajaran', $cu->fresh()->status);
    }

    public function test_participants_already_in_the_post_test_are_not_locked_out()
    {
        $user = $this->user();
        [$cu] = $this->manyCourse($user, [['types' => ['pdf']]], 'Post Test');

        $response = $this->as($user)->get('/mycourse/post?id='.$cu->id);
        $this->assertNotSame(url('/mycourse/learn?id='.$cu->id), $response->headers->get('Location'));
    }

    // --------------------------------------------------- sub-courses

    public function test_a_sub_course_not_started_cannot_be_opened()
    {
        $user = $this->user();
        [$cu, $lectures] = $this->manyCourse($user, [['types' => ['pdf']], ['types' => ['pdf']]]);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();

        $this->as($user)->get($this->learnUrl($cu, null, $lectures[1]))
            ->assertRedirect(url('/mycourse/learn?id='.$cu->id))
            ->assertSessionHas('failed');
        $this->assertSame('Belum Aktif', $lectures[1]->fresh()->status);
    }

    public function test_the_next_sub_course_needs_every_content_done_and_a_post_request()
    {
        $user = $this->user();
        [$cu, $lectures] = $this->manyCourse($user, [['types' => ['pdf', 'pdf']], ['types' => ['pdf']]]);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        $fields = ['key' => getEncryptId('next_learn'), 'lecture_id' => $lectures[0]->id, 'next_lecture_id' => $lectures[1]->id];

        $this->as($user)->get('/mycourse/process?'.http_build_query($fields))->assertStatus(405);
        $this->as($user)->post('/mycourse/process', $fields)->assertSessionHas('failed');
        $this->assertSame('Belum Aktif', $lectures[1]->fresh()->status);

        foreach ($this->rows($lectures[0]) as $row) {
            $row->forceFill(['is_view' => true, 'is_view_at' => now()])->save();
            $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $row->id]);
        }
        $this->as($user)->post('/mycourse/process', $fields)->assertRedirect(url('/mycourse/learn?id='.$cu->id));

        $this->assertSame('Pembelajaran Selesai', $lectures[0]->fresh()->status);
        $this->assertSame('Pembelajaran', $lectures[1]->fresh()->status);
    }

    public function test_the_next_sub_course_is_chosen_by_the_server()
    {
        $user = $this->user();
        [$cu, $lectures] = $this->manyCourse($user, [['types' => []], ['types' => ['pdf']], ['types' => ['pdf']]]);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();

        $this->as($user)->post('/mycourse/process', [
            'key' => getEncryptId('next_learn'),
            'lecture_id' => $lectures[0]->id,
            'next_lecture_id' => $lectures[2]->id,
        ]);

        $this->assertSame('Pembelajaran', $lectures[1]->fresh()->status);
        $this->assertSame('Belum Aktif', $lectures[2]->fresh()->status);
    }

    public function test_the_quiz_of_a_sub_course_waits_for_its_contents()
    {
        $user = $this->user();
        [$cu, $lectures] = $this->manyCourse($user, [['types' => ['pdf'], 'quiz' => true]]);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();

        $this->as($user)->get('/mycourse/quiz?id='.$lectures[0]->id)
            ->assertRedirect(url($this->learnUrl($cu, null, $lectures[0])));
        $this->assertSame('Pembelajaran', $lectures[0]->fresh()->status);
    }

    public function test_the_last_sub_course_leads_to_the_post_test_only_when_done()
    {
        $user = $this->user();
        [$cu, $lectures] = $this->manyCourse($user, [['types' => ['pdf']]]);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        $fields = ['key' => getEncryptId('from_learn_to_post'), 'lecture_id' => $lectures[0]->id];

        $this->as($user)->post('/mycourse/process', $fields)->assertSessionHas('failed');
        $this->assertSame('Pembelajaran', $cu->fresh()->status);

        $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $this->rows($lectures[0])->first()->id]);
        $this->as($user)->post('/mycourse/process', $fields)->assertRedirect(url('/mycourse/post?id='.$cu->id));
        $this->assertSame('Post Test', $cu->fresh()->status);
    }

    // --------------------------------------------------- private files

    public function test_material_files_are_served_to_their_participant_only()
    {
        $owner = $this->user();
        $cu = $this->enrol($this->course(['pdf', 'pdf']), $owner);
        $this->as($owner)->get($this->learnUrl($cu))->assertOk();
        [$first, $second] = $this->rows($cu)->all();

        $response = $this->as($owner)->get('/mycourse/file?cuc_id='.$first->id);
        $response->assertOk();
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        // Not opened yet, another participant, guest.
        $this->as($owner)->get('/mycourse/file?cuc_id='.$second->id)->assertForbidden();
        $this->as($this->user())->get('/mycourse/file?cuc_id='.$first->id)->assertForbidden();
        $this->flushSession();
        $this->get('/mycourse/file?cuc_id='.$first->id)->assertRedirect();
        // Admins open it from Preview Materi.
        $this->as($this->user('Admin'))->get('/mycourse/file?cuc_id='.$second->id)->assertOk();
    }

    public function test_files_uploaded_before_materials_became_private_are_still_served()
    {
        $owner = $this->user();
        $cu = $this->enrol($this->course(['pdf']), $owner);
        $this->as($owner)->get($this->learnUrl($cu))->assertOk();
        $item = $this->rows($cu)->first();
        Storage::disk('local')->delete($item->file);
        Storage::disk('public')->put($item->file, '%PDF-1.4 lama');

        $this->as($owner)->get('/mycourse/file?cuc_id='.$item->id)->assertOk();

        $this->artisan('content:make-private', ['--force' => true])->assertSuccessful();
        Storage::disk('public')->assertMissing($item->file);
        Storage::disk('local')->assertExists($item->file);
        $this->as($owner)->get('/mycourse/file?cuc_id='.$item->id)->assertOk();
    }

    public function test_the_learning_page_no_longer_links_to_public_storage()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['pdf']), $user);

        $this->as($user)->get($this->learnUrl($cu))->assertOk()
            ->assertDontSee('storage/course/content', false)
            ->assertSee(urlencode(url("mycourse/file?cuc_id=")), false);
    }

    public function test_the_office_viewer_link_works_only_with_a_valid_signature_for_five_minutes()
    {
        $user = $this->user();
        $cu = $this->enrol($this->course(['ppt']), $user);
        $item = null;

        // Outside "local" the page builds the signed link given to Office Online.
        config(['app.env' => 'production']);
        $html = $this->as($user)->get($this->learnUrl($cu))->assertOk()->getContent();
        config(['app.env' => 'local']);
        $this->assertSame(1, preg_match('#officeapps\.live\.com/op/embed\.aspx\?src=([^"]+)"#', $html, $match));
        $signed = urldecode(html_entity_decode($match[1]));
        $path = parse_url($signed, PHP_URL_PATH).'?'.parse_url($signed, PHP_URL_QUERY);
        $item = $this->rows($cu)->first();
        $this->assertStringContainsString('/materi/office/'.$item->id.'/materi.', $path);

        $this->flushSession();
        $this->get($path)->assertOk();
        $this->get('/materi/office/'.$item->id.'/materi.bin')->assertForbidden();
        $this->travel(4)->minutes();
        $this->get($path)->assertOk();
        $this->travel(2)->minutes();
        $this->get($path)->assertForbidden();
    }

    // ------------------------------------------------ video time rule

    private function videoCourse(?int $seconds): Course
    {
        $course = $this->course(['video', 'pdf']);
        Content::where('course_id', $course->id)->where('type', 'video')->update(['duration_video' => $seconds]);

        return $course;
    }

    public function test_a_video_cannot_be_finished_right_after_opening_it()
    {
        $user = $this->user();
        $cu = $this->enrol($this->videoCourse(120), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk()->assertSee('Video boleh dimajukan');
        [$video, $next] = $this->rows($cu)->all();
        $this->assertSame(120, (int) $video->duration_video);

        // A crafted request right after opening the page is refused: 90% of 120 s = 108 s.
        $response = $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $video->id])->assertStatus(422);
        $this->assertGreaterThan(100, $response->json('remaining'));
        $this->assertFalse($video->fresh()->is_done);
        $this->as($user)->get($this->learnUrl($cu, $next))->assertRedirect(url($this->learnUrl($cu, $video)));

        $video->forceFill(['is_view_at' => now()->subSeconds(90)])->save();
        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $video->id])->assertStatus(422);

        $video->forceFill(['is_view_at' => now()->subSeconds(110)])->save();
        $this->as($user)->postJson('/mycourse/content_done', ['cuc_id' => $video->id])->assertOk()->assertJson(['done' => true]);
        $this->as($user)->get($this->learnUrl($cu, $next))->assertOk();
    }

    public function test_the_manual_button_of_a_video_follows_the_same_time_rule()
    {
        $user = $this->user();
        $cu = $this->enrol($this->videoCourse(600), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        $video = $this->rows($cu)->first();

        $this->as($user)->post('/mycourse/content_done', ['cuc_id' => $video->id])->assertSessionHas('failed');
        $this->assertFalse($video->fresh()->is_done);
    }

    public function test_video_durations_are_read_from_the_file_on_upload()
    {
        $admin = $this->user('Admin');
        $course = Course::forceCreate(['title' => 'Kursus Video', 'type' => 'One', 'order' => 1]);

        $this->as($admin)->post('/master/course/'.$course->id.'/content/store', [
            'order' => 1,
            'title' => 'Video 1',
            'description' => 'Video',
            'type' => 'video',
            'file' => UploadedFile::fake()->createWithContent('video.mp4', self::mp4(125)),
        ])->assertRedirect(url('master/course/'.$course->id.'/content/index'))->assertSessionMissing('warning');

        $this->assertSame(125, (int) Content::where('course_id', $course->id)->value('duration_video'));
    }

    public function test_old_videos_get_their_duration_from_the_command()
    {
        $user = $this->user();
        $cu = $this->enrol($this->videoCourse(null), $user);
        $this->as($user)->get($this->learnUrl($cu))->assertOk();
        $content = Content::where('course_id', $cu->course_id)->where('type', 'video')->firstOrFail();
        Storage::disk('local')->put($content->file, self::mp4(200));

        $this->artisan('content:video-duration')->assertSuccessful();

        $this->assertSame(200, (int) $content->fresh()->duration_video);
        $this->assertSame(200, (int) $this->rows($cu)->first()->duration_video);
    }

    /** Minimal MP4 (ftyp + moov/mvhd) with the given duration. */
    private static function mp4(int $seconds): string
    {
        $box = fn (string $type, string $data) => pack('N', 8 + strlen($data)).$type.$data;
        $mvhd = $box('mvhd', "\0\0\0\0".pack('N', 0).pack('N', 0).pack('N', 1000).pack('N', $seconds * 1000)
            .pack('N', 0x00010000).pack('n', 0x0100).str_repeat("\0", 10)
            .pack('N9', 0x00010000, 0, 0, 0, 0x00010000, 0, 0, 0, 0x40000000).str_repeat("\0", 24).pack('N', 2));

        return $box('ftyp', 'isom'.pack('N', 512).'isomiso2mp41').$box('moov', $mvhd);
    }

    public function test_admins_open_material_files_from_the_master_data()
    {
        $course = $this->course(['pdf']);
        $content = Content::where('course_id', $course->id)->first();
        $other = $this->course(['pdf']);

        $this->as($this->user('Admin'))->get('/master/course/'.$course->id.'/content/file?id='.$content->id)->assertOk();
        $this->as($this->user('Admin'))->get('/master/course/'.$other->id.'/content/file?id='.$content->id)->assertNotFound();
        $this->as($this->user())->get('/master/course/'.$course->id.'/content/file?id='.$content->id)->assertForbidden();
    }
}
