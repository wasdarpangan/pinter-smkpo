<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Certificate numbers for Admin/Super Admin: count and list per user
 * (Manajemen Pengguna), number on the monitoring detail, and search by number
 * on Pemantauan Pelatihan.
 */
class CertificateVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role = 'Peserta', string $name = 'Peserta'): User
    {
        return User::factory()->create([
            'name' => $name,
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
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function course(string $title, ?int $months = null): Course
    {
        return Course::forceCreate(['title' => $title, 'type' => 'One', 'order' => 1, 'published_at' => now(), 'recertification_months' => $months]);
    }

    private function enrol(Course $course, User $user, array $extra = []): CourseUser
    {
        return CourseUser::forceCreate(array_merge([
            'course_id' => $course->id, 'user_id' => $user->id, 'status' => 'Selesai',
            'certificate' => true, 'feedback_at' => '2026-11-26 14:05:00', 'exam_result_post' => 'Lulus',
        ], $extra));
    }

    public function test_user_list_counts_issued_certificates_only()
    {
        $admin = $this->user('Admin', 'Admin Satu');
        $siti = $this->user('Peserta', 'Siti Rahma');
        $this->enrol($this->course('Dasar'), $siti, ['certificate_number' => '012/PINTERSMKPO/DITWASDAR PO BPOM/2026']);
        $this->enrol($this->course('Lanjutan'), $siti, ['certificate_number' => '013/PINTERSMKPO/DITWASDAR PO BPOM/2026']);
        // Not counted: deleted enrolment, not finished, no number.
        $this->enrol($this->course('Dihapus'), $siti, ['certificate_number' => '014/PINTERSMKPO/DITWASDAR PO BPOM/2026', 'deleted_at' => now()]);
        $this->enrol($this->course('Berjalan'), $siti, ['status' => 'Post Test', 'certificate' => false]);
        $this->enrol($this->course('Tanpa nomor'), $siti, ['certificate_number' => null]);

        $this->as($admin)->get('/management/user/index')->assertOk()
            ->assertSee('<th>Sertifikat</th>', false)
            ->assertSee('2 sertifikat')
            ->assertSee(url('management/user/certificates?id='.$siti->id), false);
    }

    public function test_user_list_query_count_does_not_grow_with_rows()
    {
        $admin = $this->user('Admin', 'Admin Satu');
        $course = $this->course('Dasar');
        $count = function () use ($admin) {
            $queries = 0;
            DB::listen(function () use (&$queries) { $queries++; });
            $this->as($admin)->get('/management/user/index?limit=50')->assertOk();

            return $queries;
        };

        $this->enrol($course, $this->user(), ['certificate_number' => '001/X/2026']);
        $few = $count();
        for ($i = 2; $i <= 6; $i++) {
            $this->enrol($course, $this->user(), ['certificate_number' => '00'.$i.'/X/2026']);
        }
        $this->assertSame($few, $count());
    }

    public function test_certificate_modal_lists_number_date_and_status()
    {
        Carbon::setTestNow('2026-11-26 15:00:00');
        $admin = $this->user('Admin');
        $siti = $this->user('Peserta', 'Siti Rahma');
        $this->enrol($this->course('Penerapan SMKPO Dasar'), $siti, ['certificate_number' => '012/PINTERSMKPO/DITWASDAR PO BPOM/2026']);
        $this->enrol($this->course('Keamanan Pangan Lanjutan', 3), $siti, [
            'certificate_number' => '004/PINTERSMKPO/DITWASDAR PO BPOM/2026', 'feedback_at' => '2026-06-10 10:00:00', 'recertify_due_at' => '2026-09-10 10:00:00',
        ]);
        $this->enrol($this->course('Belum selesai'), $siti, ['status' => 'Post Test', 'certificate' => false, 'certificate_number' => null]);

        $this->as($admin)->post('/management/user/certificates?id='.$siti->id)->assertOk()
            ->assertSee('Sertifikat &mdash; Siti Rahma', false)
            ->assertSee('Penerapan SMKPO Dasar')
            ->assertSee('012/PINTERSMKPO/DITWASDAR PO BPOM/2026')
            ->assertSee('26 November 2026')
            ->assertSee('004/PINTERSMKPO/DITWASDAR PO BPOM/2026')
            ->assertSee('Wajib Diulang')
            ->assertDontSee('Belum selesai');
    }

    public function test_certificate_modal_escapes_course_titles()
    {
        $admin = $this->user('Admin');
        $siti = $this->user('Peserta', 'Siti');
        $this->enrol($this->course('<script>alert(1)</script>'), $siti, ['certificate_number' => '001/X/2026']);

        $this->as($admin)->get('/management/user/certificates?id='.$siti->id)->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public static function adminTargets(): array
    {
        return [['Admin'], ['Super Admin']];
    }

    #[DataProvider('adminTargets')]
    public function test_certificate_modal_has_the_same_access_as_detail(string $targetRole)
    {
        $admin = $this->user('Admin');
        $target = $this->user($targetRole);
        $participant = $this->user();

        $this->as($admin)->get('/management/user/certificates?id='.$target->id)->assertForbidden();
        $this->as($admin)->get('/management/user/certificates?id='.$participant->id)->assertOk();
        $this->as($participant)->get('/management/user/certificates?id='.$participant->id)->assertForbidden();
    }

    public function test_monitoring_detail_shows_number_date_and_attempts()
    {
        $admin = $this->user('Admin');
        $siti = $this->user('Peserta', 'Siti Rahma');
        $cu = $this->enrol($this->course('Dasar'), $siti, [
            'certificate_number' => '012/PINTERSMKPO/DITWASDAR PO BPOM/2026', 'not_pass' => 1, 'post_test_max_retry' => 2,
        ]);

        $this->as($admin)->get('/monitoring/course/detail?id='.$cu->id)->assertOk()
            ->assertSee('012/PINTERSMKPO/DITWASDAR PO BPOM/2026')
            ->assertSee('26 November 2026 14:05 WIB')
            ->assertSee('2 dari 3 (1 kali ulang, maks. 2)')
            ->assertSee('Sudah Terbit');
    }

    public function test_monitoring_detail_badge_follows_the_issued_certificate_rule()
    {
        $admin = $this->user('Admin');
        // certificate flag set, but no number: not an issued certificate.
        $cu = $this->enrol($this->course('Dasar'), $this->user(), ['certificate_number' => null, 'status' => 'Feedback', 'not_pass' => 0, 'exam_result_post' => null]);

        $this->as($admin)->get('/monitoring/course/detail?id='.$cu->id)->assertOk()
            ->assertSee('Belum Selesai')->assertDontSee('Sudah Terbit')
            ->assertSee('Belum dikerjakan');
    }

    public function test_certificate_number_search_is_bound_and_not_a_column()
    {
        $admin = $this->user('Admin');
        $this->enrol($this->course('Dasar'), $this->user('Peserta', 'Siti Rahma'), ['certificate_number' => '012/PINTERSMKPO/DITWASDAR PO BPOM/2026']);

        $statements = [];
        DB::connection()->beforeExecuting(function ($query, $bindings) use (&$statements) {
            $statements[] = [$query, $bindings];
        });
        $response = $this->as($admin)->get('/monitoring/course/index?certificate_number='.urlencode('12/pinter%_'));

        $found = false;
        foreach ($statements as [$query, $bindings]) {
            if (str_contains($query, 'certificate_number ilike ?')) {
                $found = true;
                $this->assertContains('%12/pinter\\%\\_%', $bindings);
            }
        }
        $this->assertTrue($found, 'The certificate number filter was not applied.');

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }
        $response->assertOk();
        // Partial and case-insensitive; the table has no certificate number column.
        $this->as($admin)->get('/monitoring/course/index?certificate_number=pintersmkpo')->assertOk()
            ->assertSee('Siti Rahma')->assertDontSee('012/PINTERSMKPO/DITWASDAR PO BPOM/2026');
        // Wildcards are literal.
        $this->as($admin)->get('/monitoring/course/index?certificate_number=%25')->assertOk()->assertDontSee('Siti Rahma');
        $this->as($admin)->get('/monitoring/course/index?certificate_number=999%2F')->assertOk()->assertDontSee('Siti Rahma');
    }
}
