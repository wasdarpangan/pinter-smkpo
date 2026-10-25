<?php

namespace Tests\Feature\Smoke;

use App\Services\Otp\SmtpProbe;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Libraries whose major versions change during the framework upgrade:
 * dompdf (2 -> 3), flysystem (1 -> 3), the mailer (SwiftMailer -> Symfony Mailer)
 * and the "Active" menu helper. Each test
 * exercises the same API the application calls.
 */
class LibrarySmokeTest extends TestCase
{
    public function test_certificate_pdf_is_rendered_by_dompdf()
    {
        $pdf = Pdf::loadView('modules.mycourse.certificate', [
            'title' => 'Kursus Uji',
            'number' => '000/PINTERSMKPO/DITWASDAR PO BPOM/2026',
            'name' => 'Peserta Uji',
            'logo' => null,
            'bg' => null,
            'sign' => null,
            'stamp' => null,
            'signer_position' => 'Direktur',
            'signer_name' => 'Penandatangan',
            'feedback_created' => '2026-10-25',
            'contents' => [['no' => 1, 'title' => 'Materi Uji', 'lesson_hours' => 2]],
            'stamp1_top' => 0,
        ])->setPaper('a4', 'landscape');

        $output = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $output);
        $this->assertGreaterThan(1000, strlen($output));
    }

    public function test_certificate_images_are_embedded_without_remote_access()
    {
        // The certificate passes every image as a base64 data URI, so it must not
        // need dompdf's remote loading (disabled in config/dompdf.php).
        $this->assertFalse(config('dompdf.options.enable_remote'));

        $png = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('img/logo.png')));

        $output = Pdf::loadView('modules.mycourse.certificate', [
            'title' => 'Kursus Uji',
            'number' => '000/PINTERSMKPO/DITWASDAR PO BPOM/2026',
            'name' => 'Peserta Uji',
            'logo' => $png,
            'bg' => $png,
            'sign' => $png,
            'stamp' => $png,
            'signer_position' => 'Direktur',
            'signer_name' => 'Penandatangan',
            'feedback_created' => '2026-10-25',
            'contents' => [['no' => 1, 'title' => 'Materi Uji', 'lesson_hours' => 2]],
            'stamp1_top' => 0,
        ])->setPaper('a4', 'landscape')->output();

        $this->assertStringStartsWith('%PDF-', $output);
        $this->assertGreaterThanOrEqual(1, substr_count($output, '/Subtype /Image'));
    }

    public function test_local_storage_disk_reads_and_writes()
    {
        $disk = Storage::disk('local');
        $path = 'smoke/'.uniqid('', true).'.txt';

        $disk->put($path, 'isi berkas');

        $this->assertTrue($disk->exists($path));
        $this->assertSame('isi berkas', $disk->get($path));
        $this->assertSame(10, $disk->size($path));

        $disk->delete($path);
        $this->assertFalse($disk->exists($path));
    }

    public function test_active_helper_marks_the_current_menu()
    {
        $this->app['request']->server->set('REQUEST_URI', '/ticket/index');
        $this->app['request']->initialize([], [], [], [], [], ['REQUEST_URI' => '/ticket/index']);

        $this->assertSame('active', \Active::check('ticket', true));
        $this->assertSame('no', \Active::check('setting/app', true));
        // Without $deep only the exact path matches.
        $this->assertSame('no', \Active::check('ticket'));
        $this->assertSame('active', \Active::check('ticket/index'));
        $this->assertSame('active', \Active::check(['setting', 'ticket'], true));
        $this->assertTrue(\Active::checkBoolean('ticket', true));
    }

    public function test_smtp_probe_reports_an_unreachable_server_without_crashing()
    {
        // Port 1 on loopback refuses the connection immediately.
        config([
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.encryption' => 'tls',
            'mail.mailers.smtp.username' => 'mailer-user',
            'mail.mailers.smtp.password' => 'mailer-secret',
        ]);

        $this->assertFalse((new SmtpProbe())->check());
    }
}
