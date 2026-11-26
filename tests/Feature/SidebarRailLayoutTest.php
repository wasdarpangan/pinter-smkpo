<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Markup the sidebar icon rail relies on (layouts/app): the saved state is applied
 * in the <head> before any stylesheet, menu names stay readable by screen readers,
 * sub menu triggers are keyboard reachable, and the tooltip element exists.
 */
class SidebarRailLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
    }

    private ?User $user = null;

    private function pageAs(string $role, string $url): string
    {
        $this->user = $user = User::factory()->create([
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

    private function sidebar(string $html): string
    {
        $start = strpos($html, '<nav class="vertical_nav"');
        $this->assertNotFalse($start, 'Sidebar <nav> not rendered');

        return substr($html, $start, strpos($html, '</nav>', $start) - $start);
    }

    public function test_saved_state_is_applied_in_head_before_stylesheets()
    {
        $html = $this->pageAs('Peserta', 'mycertificate/index');

        $script = strpos($html, "localStorage.getItem('pinterSidebarRail') === '1'");
        $this->assertNotFalse($script);
        $this->assertLessThan(strpos($html, '</head>'), $script);
        $this->assertLessThan(strpos($html, '<link href='), $script);
        $this->assertStringContainsString("document.documentElement.classList.add('sidebar-rail')", $html);

        $this->assertStringContainsString('css/dashboard.css', $html);
        $this->assertStringContainsString('css/sidebar-rail.css', $html);
        $this->assertStringContainsString('asse/js/vertical-responsive-menu.min.js', $html);
    }

    public function test_participant_rail_markup()
    {
        $html = $this->pageAs('Peserta', 'mycertificate/index');
        $nav = $this->sidebar($html);

        $this->assertStringContainsString('<nav class="vertical_nav" aria-label="Menu utama">', $html);
        $this->assertStringContainsString('id="collapse_menu" class="collapse_menu" aria-controls="js-menu" aria-expanded="true" aria-label="Ciutkan menu"', $html);
        $this->assertStringContainsString('<div id="sidebar-rail-tooltip" class="rail-tooltip" aria-hidden="true" hidden></div>', $html);

        foreach (['Dashboard', 'Kalender Acara', 'Pelatihan', 'Pelatihan Saya', 'Sertifikat Saya', 'Tiket Laporan', 'Informasi SMKPO'] as $label) {
            $this->assertStringContainsString('<span class="menu--label">'.$label.'</span>', $nav);
        }

        // Icons are decorative; the name comes from the label (custom tooltip, not title).
        $this->assertSame(substr_count($nav, 'menu--icon'), substr_count($nav, 'menu--icon\' aria-hidden="true"') + substr_count($nav, 'menu--icon" aria-hidden="true"'));
        $this->assertDoesNotMatchRegularExpression('/class="menu--link[^"]*"[^>]*\stitle=/', $nav);

        // Active item marked; participant has no sub menu and no admin items.
        $this->assertMatchesRegularExpression('/class="menu--link active"[^>]*>\s*<i [^>]*><\/i>\s*<span class="menu--label">Sertifikat Saya</', $nav);
        $this->assertStringNotContainsString('menu--item__has_sub_menu', $nav);
        $this->assertStringNotContainsString('Pengaturan', $nav);
    }

    public function test_super_admin_sub_menus_are_keyboard_reachable_and_titled()
    {
        $nav = $this->sidebar($this->pageAs('Super Admin', 'setting/app/index'));

        foreach (['monitoring' => 'Pemantauan', 'master' => 'Master', 'setting' => 'Pengaturan', 'sharing' => 'Informasi SMKPO'] as $id => $label) {
            $this->assertMatchesRegularExpression(
                '/<label class="menu--link[^"]*" tabindex="0" role="button" aria-expanded="false" aria-controls="sub_menu_'.$id.'">\s*<i [^>]*aria-hidden="true"><\/i>\s*<span class="menu--label">'.preg_quote($label, '/').'<\/span>/',
                $nav
            );
            $this->assertStringContainsString('<ul class="sub_menu" id="sub_menu_'.$id.'">', $nav);
            $this->assertStringContainsString('<li class="sub_menu--title" aria-hidden="true">'.$label.'</li>', $nav);
        }

        // Current page: parent and child both marked active, accordion opened server side.
        $this->assertMatchesRegularExpression('/menu--item__has_sub_menu menu--subitens__opened">\s*<label class="menu--link active"[^>]*aria-controls="sub_menu_setting"/', $nav);
        $this->assertMatchesRegularExpression('/class="sub_menu--link active">App</', $nav);
    }

    public function test_admin_sees_admin_sub_menus_but_not_settings()
    {
        // isAdmin() covers Admin and Super Admin; in Pengaturan an Admin only gets
        // Keamanan Akun, the other items are Super Admin only.
        $nav = $this->sidebar($this->pageAs('Admin', 'management/user/index'));

        foreach (['monitoring', 'master', 'setting', 'sharing'] as $id) {
            $this->assertStringContainsString('id="sub_menu_'.$id.'"', $nav);
        }
        $this->assertStringContainsString('setting/security/index', $nav);
        foreach (['setting/app/index', 'setting/watzap/index', 'setting/siasn/index', 'setting/upload/index'] as $superAdminOnly) {
            $this->assertStringNotContainsString($superAdminOnly, $nav);
        }

        // The server still refuses the page itself, not only the menu.
        $admin = $this->user;
        $this->flushSession();
        $this->actingAs($admin)->withSession([
            'id' => $admin->id,
            'name' => $admin->name,
            'role' => 'Admin',
            'type_user' => $admin->type,
            'session_version' => (int) $admin->session_version,
        ])->get('/setting/app/index')->assertForbidden();
    }

    public function test_sidebar_script_tolerates_pages_without_sidebar()
    {
        $script = file_get_contents(public_path('asse/js/vertical-responsive-menu.min.js'));

        // layouts/course loads the script but has no .vertical_nav / #js-menu.
        $this->assertStringContainsString('if (!nav || !menu) {', $script);
        $this->assertStringContainsString("menu ? menu.querySelectorAll('.menu--item__has_sub_menu') : []", $script);
        $this->assertStringContainsString('if (toggleButton && nav)', $script);
    }

    public function test_sidebar_script_returns_keyboard_focus_when_rail_scroll_or_resize_closes_sub_menu()
    {
        $script = file_get_contents(public_path('asse/js/vertical-responsive-menu.min.js'));

        // Focus is checked before the panel is hidden, and only moved while the rail is shown.
        $this->assertStringContainsString('var focusInside = !!(panel && document.activeElement && panel.contains(document.activeElement));', $script);
        $this->assertStringContainsString('closeFlyout(focusInside && isRail());', $script);
        $this->assertStringContainsString('trigger.focus({ preventScroll: true });', $script);
        $this->assertSame(2, substr_count($script, 'closeFlyoutKeepingFocus();'), 'scroll and resize handlers');
    }
}
