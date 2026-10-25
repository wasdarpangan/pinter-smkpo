<?php

namespace Tests\Feature\Smoke;

use App\Models\Course;
use App\Models\CourseUser;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The participant's certificate download (mycourse/certificate) end to end:
 * template background, signature, logo and stamp are embedded as base64
 * images and the response is a PDF. Guards the dompdf 3 configuration
 * (data:// protocol, remote loading disabled) and who may open a certificate.
 */
class CertificateDownloadTest extends TestCase
{
    use RefreshDatabase;

    /** @var string */
    private $webRoot;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        // The controller reads img/... and storage/... relative to the web root.
        $this->webRoot = sys_get_temp_dir().'/cert-webroot-'.uniqid();
        $files = new Filesystem();
        $files->makeDirectory($this->webRoot.'/img', 0777, true);
        $files->makeDirectory($this->webRoot.'/storage/certificate', 0777, true);
        $files->copy(public_path('img/logo.png'), $this->webRoot.'/img/logo.png');
        $files->copy(public_path('img/stamp-bpom.png'), $this->webRoot.'/img/stamp-bpom.png');
        $files->copy(public_path('img/logo.png'), $this->webRoot.'/storage/certificate/bg.png');
        $files->copy(public_path('img/logo.png'), $this->webRoot.'/storage/certificate/sign.png');
    }

    protected function tearDown(): void
    {
        chdir(base_path());
        (new Filesystem())->deleteDirectory($this->webRoot);

        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();
    }

    private function enrolmentWithCertificate(User $owner): CourseUser
    {
        $course = Course::forceCreate([
            'title' => 'Kursus Sertifikat',
            'type' => 'One',
            'order' => 1,
            'lesson_hours' => 4,
            'certificate_bg' => 'certificate/bg.png',
            'certificate_sign' => 'certificate/sign.png',
            'certificate_signer_position' => 'Direktur',
            'certificate_signer_name' => 'Penandatangan',
        ]);

        return CourseUser::forceCreate([
            'course_id' => $course->id,
            'user_id' => $owner->id,
            'status' => 'Selesai',
            'certificate_number' => '001/PINTERSMKPO/2026',
            'feedback_at' => '2026-10-25 10:00:00',
        ]);
    }

    private function download(User $viewer, CourseUser $enrolment)
    {
        chdir($this->webRoot);
        $response = $this->withSession([
            'id' => $viewer->id,
            'role' => $viewer->role,
            'session_version' => (int) $viewer->session_version,
        ])->get('/mycourse/certificate?id='.$enrolment->id);
        chdir(base_path());

        return $response;
    }

    private function assertCertificatePdf($response): void
    {
        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        // Background, logo, signature and stamp.
        $this->assertGreaterThanOrEqual(3, substr_count($pdf, '/Subtype /Image'));
    }

    public function test_participant_downloads_the_certificate_as_pdf()
    {
        $owner = $this->user('Peserta');

        $this->assertCertificatePdf($this->download($owner, $this->enrolmentWithCertificate($owner)));
    }

    // Only the owner and administrators may open a certificate.

    public function test_another_participant_cannot_open_the_certificate()
    {
        $enrolment = $this->enrolmentWithCertificate($this->user('Peserta'));

        $this->download($this->user('Peserta'), $enrolment)->assertForbidden();
    }

    public function test_administrators_can_open_any_certificate()
    {
        $enrolment = $this->enrolmentWithCertificate($this->user('Peserta'));

        $this->assertCertificatePdf($this->download($this->user('Admin'), $enrolment));
        $this->assertCertificatePdf($this->download($this->user('Super Admin'), $enrolment));
    }
}
