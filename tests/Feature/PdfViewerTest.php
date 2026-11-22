<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PDF viewer of the training materials (package wai/flipbook): only for
 * logged-in users and only for files of this application; the package route
 * that fetches any URL from the server (/pdf/remote) is closed.
 */
class PdfViewerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function login(): void
    {
        $user = User::factory()->create([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();

        $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    public function test_the_remote_route_is_closed()
    {
        $target = urlencode('http://169.254.169.254/latest/meta-data/');

        $this->get('/pdf/remote?url='.$target)->assertNotFound();
        $this->post('/pdf/remote?url='.$target)->assertNotFound();

        $this->login();
        $this->get('/pdf/remote?url='.$target)->assertNotFound();
    }

    public function test_the_viewer_needs_a_login()
    {
        $this->get('/pdf?url='.urlencode(url('mycourse/file?cuc_id=x')))->assertRedirect();
    }

    public function test_a_logged_in_user_opens_files_of_the_application_without_download_buttons()
    {
        $this->login();

        $this->get('/pdf?url='.urlencode(url('mycourse/file?cuc_id=x')))
            ->assertOk()
            ->assertSee('btnDownloadPdf: { enabled: false }', false)
            ->assertSee('btnPrint: { enabled: false }', false)
            ->assertSee('<html lang="id">', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_urls_of_other_hosts_are_refused()
    {
        $this->login();

        $this->get('/pdf?url='.urlencode('http://10.0.0.5/internal.pdf'))->assertNotFound();
        $this->get('/pdf?url='.urlencode('file:///etc/passwd'))->assertNotFound();
        $this->get('/pdf?url[]=x')->assertNotFound();
    }
}
