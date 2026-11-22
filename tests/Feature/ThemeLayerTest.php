<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Global theme layer (public/css/theme.css): loaded after the template CSS in
 * layouts app, auth and course; turned on with class "thm" on <body> for
 * template pages and left off for pages that declare @section('redesigned').
 */
class ThemeLayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private function pageAs(string $role, string $url): string
    {
        $user = User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ])->fresh();

        return $this->actingAs($user)->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $role,
            'type_user' => $user->type,
            'session_version' => (int) $user->session_version,
        ])->get('/'.$url)->assertOk()->getContent();
    }

    private function bodyTag(string $html): string
    {
        $this->assertSame(1, preg_match('/<body\b[^>]*>/', $html, $match), 'No <body> tag');

        return $match[0];
    }

    private function assertThemed(string $html): void
    {
        $this->assertMatchesRegularExpression('/class="thm"/', $this->bodyTag($html));

        $theme = strpos($html, 'css/theme.css');
        $this->assertNotFalse($theme, 'theme.css is not loaded');
        $this->assertLessThan(strpos($html, '</head>'), $theme);
        // After every template stylesheet it has to override.
        foreach (['asse/css/style.css', 'asse/css/night-mode.css', 'bootstrap/css/bootstrap.min.css', 'semantic/semantic.min.css', 'css/dashboard.css'] as $css) {
            $position = strpos($html, $css);
            $this->assertNotFalse($position, $css.' is not loaded');
            $this->assertLessThan($theme, $position, $css.' is loaded after theme.css');
        }
    }

    private function assertNotThemed(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression('/\bthm\b/', $this->bodyTag($html));
    }

    public function test_template_pages_on_the_app_layout_are_themed()
    {
        $html = $this->pageAs('Super Admin', 'management/user/index');
        $this->assertThemed($html);
        $this->assertStringContainsString('class="sa4d25 thm-c app-shell__main"', $html);

        $this->assertThemed($this->pageAs('Peserta', 'ticket/create'));
    }

    public function test_auth_pages_are_themed()
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertThemed($html);
        // Sign-in pages use the two-column shell; its content area is the themed area.
        $this->assertStringContainsString('class="thm-auth thm-c"', $html);
        $this->assertStringNotContainsString('sign_in_up_bg', $html);
    }

    public function test_redesigned_pages_are_left_out()
    {
        $this->assertNotThemed($this->get('/syarat-ketentuan')->assertOk()->getContent());
        $this->assertNotThemed($this->get('/kebijakan-privasi')->assertOk()->getContent());
        $this->assertNotThemed($this->pageAs('Peserta', 'event/index'));
        $this->assertNotThemed($this->pageAs('Peserta', 'file-sharing-pinter-smpko'));
    }

    public function test_dashboards_are_left_out()
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The dashboard queries use PostgreSQL-only syntax.');
        }

        $this->assertNotThemed($this->pageAs('Peserta', 'dashboard'));
        $this->assertNotThemed($this->pageAs('Super Admin', 'dashboard'));
    }

    public function test_main_form_actions_use_primary_not_danger()
    {
        $html = $this->pageAs('Peserta', 'ticket/create');

        $this->assertStringContainsString('class="btn btn-primary" type="submit" id="btn-submit"', $html);
        $this->assertStringContainsString('class="btn btn-secondary" href=', $html);
        $this->assertStringNotContainsString('btn-danger', $html);
    }

    public function test_footer_is_the_light_footer_on_every_app_page()
    {
        foreach ([['Peserta', 'ticket/create'], ['Peserta', 'event/index'], ['Super Admin', 'management/user/index']] as [$role, $url]) {
            $html = $this->pageAs($role, $url);

            $this->assertStringContainsString('<div class="wrapper app-shell">', $html, $url);
            $this->assertSame(1, substr_count($html, '<footer class="app-footer">'), $url);
            $this->assertStringContainsString('&copy; '.now()->year.' <a href="https://peredaranpangan.pom.go.id/" target="_blank" rel="noopener">', $html, $url);
            $this->assertStringContainsString('href="'.url('syarat-ketentuan').'" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>', $html, $url);
            $this->assertStringContainsString('href="'.url('kebijakan-privasi').'" target="_blank" rel="noopener">Kebijakan Privasi</a>', $html, $url);
            // The old dark footer and its inline script are gone.
            $this->assertStringNotContainsString('fotb_left', $html, $url);
            $this->assertStringNotContainsString('document.write', $html, $url);
        }
    }

    public function test_credential_confirmation_uses_primary()
    {
        $html = $this->pageAs('Super Admin', 'setting/app/index');

        $this->assertStringContainsString('class="btn btn-primary" id="credential-confirm-submit"', $html);
        // The button says what it does: the dialog script shows one label per mode (save / clear).
        $this->assertStringContainsString('<span data-mode-text="save">Konfirmasi</span><span data-mode-text="clear" class="d-none">Hapus isian kredensial</span>', $html);
    }

    public function test_user_filters_are_labelled_native_selects_in_the_table_toolbar()
    {
        $html = $this->pageAs('Super Admin', 'management/user/index');

        // Pendaftaran, Peran and Status filters: native selects with a label, same ids and names.
        foreach (['type', 'role', 'status'] as $filter) {
            $this->assertMatchesRegularExpression('/<label class="thm-toolbar__label" for="'.$filter.'">/', $html);
            $this->assertMatchesRegularExpression('/<select[^>]*class="custom-select"[^>]*id="'.$filter.'"|<select[^>]*id="'.$filter.'"[^>]*class="custom-select"/', $html);
        }
        $this->assertStringContainsString('class="thm-toolbar"', $html);
        $this->assertStringNotContainsString('ui hj145 dropdown', $html);
    }
}
