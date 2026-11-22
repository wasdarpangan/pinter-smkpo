<?php

namespace Tests\Feature\Smoke;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\Reference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Baseline for the framework upgrade: every page below must keep the
 * exact status (and content type for 200) it had on Laravel 8.83 / PHP 8.3.36.
 * A Blade, helper, package or routing regression shows up as a changed status.
 *
 * Not covered here, on purpose:
 * - dashboard: its queries use PostgreSQL-only syntax (::) that SQLite cannot run.
 * - master/course/{id}/question/create: it already fails before the upgrade
 *   (undefined $content).
 * - master/course/certificate_preview: needs the template files on disk; covered
 *   by Feature/PrivateUploadFileTest.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        'course/index' => [404, ''],
        'course/list' => [200, 'text/html'],
        'course/view?id={course}' => [200, 'text/html'],
        'file-sharing-pinter-smpko' => [200, 'text/html'],
        'general/switch-year' => [200, 'application/json'],
        'get/device-wa' => [200, 'application/json'],
        'logs/index' => [200, 'text/html'],
        'management/user/create' => [200, 'text/html'],
        'management/user/export' => [200, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'management/user/index' => [200, 'text/html'],
        'master/course/category/create' => [200, 'text/html'],
        'master/course/category/index' => [200, 'text/html'],
        'master/course/certificate?id={course}' => [200, 'text/html'],
        'master/course/create' => [200, 'text/html'],
        'master/course/detail?id={course}' => [200, 'text/html'],
        'master/course/edit?id={course}' => [200, 'text/html'],
        'master/course/index' => [200, 'text/html'],
        'master/course/{course}/content/create' => [200, 'text/html'],
        'master/course/{course}/content/index' => [200, 'text/html'],
        'master/course/{course}/question/index' => [200, 'text/html'],
        'master/course/{course}/quiz/index' => [200, 'text/html'],
        'master/course/{course}/sub/create' => [403, ''],
        'master/course/{course}/sub/index' => [403, ''],
        'master/course/{course}/survey/index' => [200, 'text/html'],
        'master/survey/create' => [404, ''],
        'master/survey/index' => [404, ''],
        'monitoring/course/certificate_export' => [200, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'monitoring/course/detail?id={enrolment}' => [200, 'text/html'],
        'monitoring/course/index' => [200, 'text/html'],
        'monitoring/ulasan/detail?id={course}' => [302, ''],
        'monitoring/ulasan/export' => [200, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'monitoring/ulasan/index' => [200, 'text/html'],
        'mycertificate/index' => [200, 'text/html'],
        'mycourse/certificate?id={enrolment}' => [302, ''],
        'mycourse/index' => [200, 'text/html'],
        'mycourse/exam_result?id={enrolment}' => [404, ''],
        'mycourse/learn?id={enrolment}' => [302, ''],
        'mycourse/pre?id={enrolment}' => [302, ''],
        'mycourse/start?id={enrolment}' => [302, ''],
        'mycourse/survey?id={enrolment}' => [302, ''],
        'profile/dashboard-export' => [404, ''],
        'profile/edit' => [200, 'text/html'],
        'profile/index' => [200, 'text/html'],
        'profile/password' => [200, 'text/html'],
        'setting/app/index' => [200, 'text/html'],
        'setting/app/info' => [404, ''],
        'setting/upload/index' => [200, 'text/html'],
        'setting/watzap/index' => [200, 'text/html'],
        'sharing/dashboard/index' => [200, 'text/html'],
        'sharing/document/category' => [200, 'text/html'],
        'sharing/document/index' => [200, 'text/html'],
        'ticket/create' => [200, 'text/html'],
        'ticket/export' => [200, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ticket/index' => [200, 'text/html'],
        'ticket/list' => [200, 'text/html'],
    ];

    private const PARTICIPANT_PAGES = [
        'course/index' => [404, ''],
        'course/list' => [200, 'text/html'],
        'course/view?id={course}' => [200, 'text/html'],
        'file-sharing-pinter-smpko' => [200, 'text/html'],
        'general/switch-year' => [200, 'application/json'],
        'get/device-wa' => [200, 'application/json'],
        'logs/index' => [403, ''],
        'management/user/create' => [403, ''],
        'management/user/export' => [403, ''],
        'management/user/index' => [403, ''],
        'master/course/category/create' => [403, ''],
        'master/course/category/index' => [403, ''],
        'master/course/certificate?id={course}' => [403, ''],
        'master/course/create' => [403, ''],
        'master/course/detail?id={course}' => [403, ''],
        'master/course/edit?id={course}' => [403, ''],
        'master/course/index' => [403, ''],
        'master/course/{course}/content/create' => [403, ''],
        'master/course/{course}/content/index' => [403, ''],
        'master/course/{course}/question/index' => [403, ''],
        'master/course/{course}/quiz/index' => [403, ''],
        'master/course/{course}/sub/create' => [403, ''],
        'master/course/{course}/sub/index' => [403, ''],
        'master/course/{course}/survey/index' => [403, ''],
        'master/survey/create' => [404, ''],
        'master/survey/index' => [404, ''],
        'monitoring/course/certificate_export' => [403, ''],
        'monitoring/course/detail?id={enrolment}' => [403, ''],
        'monitoring/course/index' => [403, ''],
        'monitoring/ulasan/detail?id={course}' => [403, ''],
        'monitoring/ulasan/export' => [403, ''],
        'monitoring/ulasan/index' => [403, ''],
        'mycertificate/index' => [200, 'text/html'],
        'mycourse/certificate?id={enrolment}' => [302, ''],
        'mycourse/index' => [200, 'text/html'],
        'mycourse/exam_result?id={enrolment}' => [404, ''],
        'mycourse/learn?id={enrolment}' => [302, ''],
        'mycourse/pre?id={enrolment}' => [302, ''],
        'mycourse/start?id={enrolment}' => [302, ''],
        'mycourse/survey?id={enrolment}' => [302, ''],
        'profile/dashboard-export' => [404, ''],
        'profile/edit' => [200, 'text/html'],
        'profile/index' => [200, 'text/html'],
        'profile/password' => [200, 'text/html'],
        'setting/app/index' => [403, ''],
        'setting/app/info' => [403, ''],
        'setting/upload/index' => [403, ''],
        'setting/watzap/index' => [403, ''],
        'sharing/dashboard/index' => [403, ''],
        'sharing/document/category' => [403, ''],
        'sharing/document/index' => [403, ''],
        'ticket/create' => [200, 'text/html'],
        'ticket/export' => [403, ''],
        'ticket/index' => [200, 'text/html'],
        'ticket/list' => [403, ''],
    ];
    /** @var string */
    private $courseId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        $category = Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Kategori Uji', 'order' => 1]);
        // Published: course/view only opens courses shown in the catalog.
        $course = Course::forceCreate(['title' => 'Kursus Uji', 'description' => 'Deskripsi', 'category_id' => $category->id, 'type' => 'Pelatihan', 'order' => 1, 'published_at' => now()]);
        $sub = Course::forceCreate(['title' => 'Sub Uji', 'course_id' => $course->id, 'order' => 1]);
        Content::forceCreate(['course_id' => $sub->id, 'title' => 'Materi Uji', 'type' => 'Link', 'link' => 'https://example.test', 'order' => 1]);

        $this->courseId = $course->id;
    }

    public function test_admin_pages_keep_their_baseline_responses()
    {
        $this->assertPages('Super Admin', self::ADMIN_PAGES);
    }

    // Admin: same pages as Super Admin, except Pengaturan App/Whatsapp (Super Admin only).
    public function test_admin_role_pages_keep_their_baseline_responses()
    {
        $this->assertPages('Admin', array_merge(self::ADMIN_PAGES, [
            'setting/app/index' => [403, ''],
            'setting/app/info' => [403, ''],
            'setting/upload/index' => [403, ''],
            'setting/watzap/index' => [403, ''],
        ]));
    }

    public function test_participant_pages_keep_their_baseline_responses()
    {
        $this->assertPages('Peserta', self::PARTICIPANT_PAGES);
    }

    private function assertPages(string $role, array $pages): void
    {
        // fresh(): session_version must match the database default.
        $user = User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();

        Course::whereKey($this->courseId)->update(['created_by' => $user->id, 'updated_by' => $user->id]);
        $enrolment = CourseUser::forceCreate(['course_id' => $this->courseId, 'user_id' => $user->id]);

        $mismatches = [];

        foreach ($pages as $url => [$status, $contentType]) {
            $url = strtr($url, ['{course}' => $this->courseId, '{enrolment}' => $enrolment->id]);

            $this->flushSession();

            // Certificate pages read img/... relative to public/, like the web server.
            chdir(public_path());
            $response = $this->actingAs($user)->withSession([
                'id' => $user->id,
                'name' => $user->name,
                'role' => $role,
                'type_user' => $user->type,
                'session_version' => (int) $user->session_version,
            ])->get('/'.$url);
            chdir(base_path());

            $actualStatus = $response->getStatusCode();
            $actualType = $actualStatus === 200 ? (string) strtok((string) $response->headers->get('Content-Type'), ';') : '';

            if ($actualStatus !== $status || $actualType !== $contentType) {
                $exception = $response->baseResponse->exception ?? null;
                $mismatches[] = sprintf('%s: expected %d %s, got %d %s%s', $url, $status, $contentType, $actualStatus, $actualType,
                    $exception ? ' ('.get_class($exception).': '.$exception->getMessage().')' : '');
            }
        }

        $this->assertSame([], $mismatches, implode("\n", $mismatches));
    }
}
