<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use App\Models\User;
use App\Support\MyCourseCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * "Pelatihan Saya" (mycourse/index): status tabs with counts, one main action per
 * status, real progress, empty states, and the same list rules as before.
 */
class MyCourseIndexTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name = 'Rina'): User
    {
        return User::factory()->create([
            'name' => $name,
            'status' => 'Aktif',
            'role' => 'Peserta',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function course(string $title, array $attributes = []): Course
    {
        return Course::forceCreate(array_merge(['title' => $title, 'type' => 'One', 'order' => 1, 'published_at' => now()], $attributes));
    }

    private function enrol(User $user, Course $course, ?string $status, array $attributes = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge(['course_id' => $course->id, 'user_id' => $user->id, 'status' => $status], $attributes));
    }

    private function page(User $user, string $query = ''): string
    {
        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => 'Peserta',
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ])->get('/mycourse/index'.$query)->assertOk()->getContent();
    }

    private function tabCount(string $html, string $tab): int
    {
        $label = preg_quote(MyCourseCard::TABS[$tab], '#');
        $this->assertSame(1, preg_match('#'.$label.'<span class="mc-count">(\d+)</span>#', $html, $m), 'Tab '.$tab.' not found');

        return (int) $m[1];
    }

    public function test_tabs_filter_by_status_and_show_counts(): void
    {
        $user = $this->user();
        $this->enrol($user, $this->course('Pelatihan Berjalan'), 'Pembelajaran');
        $this->enrol($user, $this->course('Pelatihan Baru'), null);
        $this->enrol($user, $this->course('Pelatihan Tamat'), 'Selesai', ['certificate_number' => '001/X']);
        // Not counted: someone else's enrolment, a deleted course, a sub-course row.
        $this->enrol($this->user('Budi'), $this->course('Milik Budi'), 'Pembelajaran');
        $this->enrol($user, $this->course('Sudah Dihapus', ['deleted_at' => now()]), 'Pembelajaran');

        $all = $this->page($user);
        $this->assertSame([3, 2, 1], [$this->tabCount($all, 'semua'), $this->tabCount($all, 'berjalan'), $this->tabCount($all, 'selesai')]);
        $this->assertStringContainsString('Pelatihan Berjalan', $all);
        $this->assertStringContainsString('Pelatihan Tamat', $all);
        $this->assertStringNotContainsString('Milik Budi', $all);
        $this->assertStringNotContainsString('Sudah Dihapus', $all);

        $ongoing = $this->page($user, '?tab=berjalan');
        $this->assertStringContainsString('Pelatihan Berjalan', $ongoing);
        $this->assertStringContainsString('Pelatihan Baru', $ongoing);
        $this->assertStringNotContainsString('Pelatihan Tamat', $ongoing);
        $this->assertSame(3, $this->tabCount($ongoing, 'semua'));

        $done = $this->page($user, '?tab=selesai');
        $this->assertStringContainsString('Pelatihan Tamat', $done);
        $this->assertStringNotContainsString('Pelatihan Berjalan', $done);
        $this->assertStringContainsString('aria-current="page"', $done);
    }

    public function test_unknown_or_array_tab_falls_back_to_all(): void
    {
        $user = $this->user();
        $this->enrol($user, $this->course('Pelatihan Tamat'), 'Selesai');
        $this->enrol($user, $this->course('Pelatihan Berjalan'), 'Pembelajaran');

        foreach (['?tab=lainnya', '?tab[]=selesai', "?tab=selesai' or 1=1--"] as $query) {
            $html = $this->page($user, $query);
            $this->assertStringContainsString('Pelatihan Tamat', $html, $query);
            $this->assertStringContainsString('Pelatihan Berjalan', $html, $query);
        }
    }

    public function test_main_action_follows_the_status(): void
    {
        $user = $this->user();
        $cases = [
            ['Pelatihan A', null, null, 'Mulai Pre Test', 'mycourse/start'],
            ['Pelatihan B', 'Pembelajaran', null, 'Lanjutkan belajar', 'mycourse/start'],
            ['Pelatihan C', 'Post Test', null, 'Kerjakan Post Test', 'mycourse/start'],
            ['Pelatihan D', 'Feedback', null, 'Isi feedback', 'mycourse/start'],
            ['Pelatihan E', 'Selesai', '009/PINTERSMKPO', 'Unduh sertifikat', 'mycourse/certificate'],
        ];
        foreach ($cases as [$title, $status, $cert]) {
            $this->enrol($user, $this->course($title), $status, ['certificate_number' => $cert]);
        }

        $html = $this->page($user);
        foreach ($cases as [$title, $status, $cert, $label, $route]) {
            $enrolment = CourseUser::whereHas('course', fn ($q) => $q->where('title', $title))->first();
            $this->assertMatchesRegularExpression(
                '#href="[^"]*'.preg_quote($route.'?id='.$enrolment->id, '#').'"[^>]*>\s*<i class="uil [^"]+" aria-hidden="true"></i> '.preg_quote($label, '#').'\s*</a>#',
                $html,
                $title
            );
        }
        // Certificate opens in a new tab; only finished enrolments get the preview menu.
        $this->assertStringContainsString('target="_blank" rel="noopener"', $html);
        $this->assertSame(1, substr_count($html, 'class="mc-more"'));
        $this->assertSame(1, substr_count($html, 'mycourse/preview-materi?id='));
    }

    public function test_status_and_category_are_readable_by_assistive_technology(): void
    {
        $user = $this->user();
        $category = \App\Models\Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Keamanan Pangan', 'order' => 1]);
        $this->enrol($user, $this->course('Pelatihan A', ['category_id' => $category->id]), 'Pre Test');
        $this->enrol($user, $this->course('Pelatihan B'), 'Selesai');
        $this->enrol($user, $this->course('Pelatihan C', ['category_id' => $category->id]), null);

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($this->page($user));
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $texts = [];
        foreach ($xpath->query('//article[contains(@class,"mc-card")]') as $card) {
            $readable = $xpath->query('.//p[@class="sr-only"]', $card);
            $this->assertSame(1, $readable->length);
            // Not inside anything hidden from assistive technology.
            $this->assertSame(0, $xpath->query('ancestor-or-self::*[@aria-hidden="true"]', $readable->item(0))->length);
            $texts[] = preg_replace('/\s+/', ' ', trim($readable->item(0)->textContent));
        }
        sort($texts);
        $this->assertSame([
            'Kategori: Keamanan Pangan. Status: Belum mulai.',
            'Kategori: Keamanan Pangan. Status: Pre Test.',
            'Status: Selesai.',
        ], $texts);
    }

    public function test_status_badges(): void
    {
        $this->assertSame(['label' => 'Belum mulai', 'tone' => 'neutral'], MyCourseCard::badge(null));
        $this->assertSame('Pre Test', MyCourseCard::badge('Selesai Pre Test')['label']);
        $this->assertSame('Pembelajaran', MyCourseCard::badge('Selesai Kuis')['label']);
        $this->assertSame('warning', MyCourseCard::badge('Feedback')['tone']);
        $this->assertSame('success', MyCourseCard::badge('Selesai')['tone']);
        // No certificate number yet: the finished page, not the certificate.
        $this->assertStringContainsString('mycourse/start?id=x', MyCourseCard::action('x', 'Selesai', null)['url']);
    }

    public function test_progress_uses_the_learning_numbers(): void
    {
        $user = $this->user();
        $course = $this->course('Pelatihan Progres');
        $enrolment = $this->enrol($user, $course, 'Pembelajaran');
        foreach (range(1, 4) as $i) {
            $content = Content::forceCreate(['course_id' => $course->id, 'title' => 'Materi '.$i, 'type' => 'Link', 'link' => 'https://example.test', 'order' => $i]);
            CourseUserContent::forceCreate(['course_user_id' => $enrolment->id, 'content_id' => $content->id, 'title' => $content->title, 'order' => $i, 'type' => 'Link', 'is_done' => $i <= 3]);
        }

        $html = $this->page($user);

        $this->assertStringContainsString('3 dari 4 materi selesai', $html);
        $this->assertStringContainsString('aria-valuenow="75"', $html);
        $this->assertStringContainsString('style="width: 75%"', $html);
    }

    public function test_empty_states(): void
    {
        $html = $this->page($this->user());
        $this->assertStringContainsString('Anda belum mengikuti pelatihan', $html);
        $this->assertStringContainsString('course/list', $html);
        $this->assertStringNotContainsString('class="mc-tabs"', $html);

        $user = $this->user('Budi');
        $this->enrol($user, $this->course('Pelatihan Berjalan'), 'Pembelajaran');
        $html = $this->page($user, '?tab=selesai');
        $this->assertStringContainsString('Belum ada pelatihan di tab Selesai.', $html);
        $this->assertStringContainsString('Tampilkan semua pelatihan', $html);
    }

    public function test_titles_and_categories_are_escaped(): void
    {
        $user = $this->user();
        $category = \App\Models\Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => '<b>Kategori</b>', 'order' => 1]);
        $this->enrol($user, $this->course('<script>alert(1)</script>', ['category_id' => $category->id]), 'Pembelajaran');

        $html = $this->page($user);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Kategori&lt;/b&gt;', $html);
    }

    public function test_description_and_unknown_status_are_escaped(): void
    {
        $user = $this->user();
        $this->enrol($user, $this->course('Pelatihan Deskripsi', ['description' => "<img src=x onerror=alert(1)>\nBaris dua"]), 'Pembelajaran');
        $this->enrol($user, $this->course('Pelatihan Status Aneh'), '<b>Status</b>');

        $html = $this->page($user);

        // Description: escaped first, then only the line break becomes <br />.
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;<br />', $html);
        // A status value the page does not know is shown as text (badge and screen reader text).
        $this->assertStringNotContainsString('<b>Status</b>', $html);
        $this->assertSame(2, substr_count($html, '&lt;b&gt;Status&lt;/b&gt;'));
    }

    public function test_search_text_is_escaped_in_the_empty_state(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The search uses ilike (PostgreSQL).');
        }

        $user = $this->user();
        $this->enrol($user, $this->course('Pelatihan Ada'), 'Pembelajaran');

        $html = $this->page($user, '?q='.urlencode('"><svg onload=alert(1)>'));

        $this->assertStringContainsString('Tidak ada pelatihan yang cocok', $html);
        $this->assertStringNotContainsString('<svg onload=alert(1)>', $html);
        $this->assertStringNotContainsString('"><svg', $html);
    }

    public function test_a_failing_list_is_logged_and_never_redirects_to_itself(): void
    {
        $user = $this->user();
        $this->enrol($user, $this->course('Pelatihan'), 'Pembelajaran');
        $this->app->bind(\App\Services\Learning\LearningGate::class, fn () => new class extends \App\Services\Learning\LearningGate {
            public function progressMany(iterable $enrolments): array
            {
                throw new \RuntimeException('progress failed');
            }
        });
        $reported = [];
        $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            ->reportable(function (\RuntimeException $e) use (&$reported) { $reported[] = $e->getMessage(); });

        $session = ['id' => $user->id, 'name' => $user->name, 'role' => 'Peserta', 'type_user' => $user->type, 'session_version' => (int) $user->session_version];

        // Plain list: an error page, not a redirect loop.
        $this->actingAs($user)->withSession($session)->get('/mycourse/index')->assertStatus(500);
        // With a filter: one redirect to the plain list, with a message.
        $this->actingAs($user)->withSession($session)->get('/mycourse/index?tab=selesai')
            ->assertRedirect(url('mycourse/index'))
            ->assertSessionHas('failed');
        $this->assertSame(['progress failed', 'progress failed'], $reported);
    }

    public function test_search_keeps_the_tab_and_counts_follow_it(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The search uses ilike (PostgreSQL).');
        }

        $user = $this->user();
        $this->enrol($user, $this->course('Label Pangan'), 'Selesai');
        $this->enrol($user, $this->course('Label Iklan'), 'Pembelajaran');
        $this->enrol($user, $this->course('Higiene'), 'Pembelajaran');

        $html = $this->page($user, '?tab=selesai&q=label');

        $this->assertSame([2, 1, 1], [$this->tabCount($html, 'semua'), $this->tabCount($html, 'berjalan'), $this->tabCount($html, 'selesai')]);
        $this->assertStringContainsString('Label Pangan', $html);
        $this->assertStringNotContainsString('Label Iklan', $html);
        $this->assertStringContainsString('<input type="hidden" name="tab" value="selesai">', $html);
        $this->assertStringContainsString('href="'.url('mycourse/index').'?tab=berjalan&amp;q=label"', $html);
    }
}
