<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use App\Services\Learning\IframeLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "iframe" materials only accept https links (optionally from allowed hosts),
 * checked when saved and again when shown to participants.
 */
class IframeContentLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'content.iframe_allowed_hosts' => []]);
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

    private function store(User $admin, Course $course, string $link)
    {
        return $this->as($admin)->from('/master/course/'.$course->id.'/content/create')->post('/master/course/'.$course->id.'/content/store', [
            'order' => 1,
            'title' => 'Video Embed',
            'description' => 'Materi',
            'type' => 'iframe',
            'link' => $link,
            'duration_iframe' => 2,
        ]);
    }

    public static function rejectedLinks(): array
    {
        return [
            'javascript' => ['javascript:alert(document.cookie)'],
            'javascript upper case' => ['JaVaScRiPt:alert(1)'],
            'data' => ['data:text/html,<script>alert(1)</script>'],
            'http' => ['http://www.youtube.com/embed/abc'],
            'credentials' => ['https://user:pass@www.youtube.com/embed/abc'],
            'not a url' => ['www.youtube.com/embed/abc'],
            'whitespace' => ["https://www.youtube.com/embed/abc\njavascript:alert(1)"],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('rejectedLinks')]
    public function test_unsafe_links_are_rejected_on_save(string $link)
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);

        $this->store($this->user('Admin'), $course, $link)->assertSessionHasErrors('link');
        $this->assertSame(0, Content::where('course_id', $course->id)->count());
    }

    public function test_https_links_are_saved()
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);

        $this->store($this->user('Admin'), $course, 'https://www.youtube.com/embed/abc?rel=0')
            ->assertRedirect(url('master/course/'.$course->id.'/content/index'));
        $this->assertSame('https://www.youtube.com/embed/abc?rel=0', Content::where('course_id', $course->id)->value('link'));
    }

    public function test_the_host_allowlist_applies_when_configured()
    {
        config(['content.iframe_allowed_hosts' => ['www.youtube.com', '.vimeo.com']]);
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);
        $admin = $this->user('Admin');

        $this->store($admin, $course, 'https://evil.example.com/embed')->assertSessionHasErrors('link');
        $this->store($admin, $course, 'https://www.youtube.com.evil.example/embed')->assertSessionHasErrors('link');
        $this->assertTrue(IframeLink::isAllowed('https://player.vimeo.com/video/1'));
        $this->assertTrue(IframeLink::isAllowed('https://vimeo.com/video/1'));
        $this->assertFalse(IframeLink::isAllowed('https://notvimeo.com/video/1'));
        $this->store($admin, $course, 'https://www.youtube.com/embed/abc')->assertSessionHasNoErrors();
    }

    public function test_an_unsafe_link_saved_earlier_is_not_loaded_for_participants()
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);
        Content::forceCreate(['course_id' => $course->id, 'title' => 'Lama', 'description' => 'x', 'order' => 1, 'type' => 'iframe', 'link' => 'javascript:alert(1)', 'duration_iframe' => 60]);
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai Pre Test']);

        $this->as($user)->get('/mycourse/learn?id='.$cu->id)
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertSee('Link materi ini tidak dapat ditampilkan');

        $this->artisan('content:check-iframe-links')
            ->expectsOutputToContain('Materi "Lama"')
            ->assertSuccessful();
    }

    public function test_a_valid_link_is_loaded_for_participants()
    {
        $course = Course::forceCreate(['title' => 'Kursus', 'type' => 'One', 'order' => 1]);
        Content::forceCreate(['course_id' => $course->id, 'title' => 'Baru', 'description' => 'x', 'order' => 1, 'type' => 'iframe', 'link' => 'https://www.youtube.com/embed/abc', 'duration_iframe' => 60]);
        $user = $this->user();
        $cu = CourseUser::forceCreate(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai Pre Test']);

        $this->as($user)->get('/mycourse/learn?id='.$cu->id)
            ->assertOk()
            ->assertSee('src="https://www.youtube.com/embed/abc?controls=0"', false);
    }
}
