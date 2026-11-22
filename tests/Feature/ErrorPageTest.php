<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Error pages (resources/views/errors): one shell (errors/layout) with the sign-in look,
 * Indonesian text, and a button to the Dashboard for a logged-in session or to the
 * landing page otherwise. Status codes and the noindex/lang rules stay as they were
 * (SeoIndexingTest).
 */
class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        // The "errors::" namespace is registered by the exception handler when it renders.
        (new \Illuminate\Foundation\Exceptions\RegisterErrorViewPaths)();
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'terms_version' => config('privacy.terms.version'),
            'terms_accepted_at' => now(),
        ])->fresh();
    }

    private function as(User $actor)
    {
        return $this->withSession([
            'id' => $actor->id,
            'name' => $actor->name,
            'role' => $actor->role,
            'session_version' => (int) $actor->session_version,
        ]);
    }

    private function render(string $view, $exception, ?string $sessionUserId = null): string
    {
        if ($sessionUserId !== null) {
            $session = $this->app['session']->driver();
            $session->start();
            $session->put('id', $sessionUserId);
            request()->setLaravelSession($session);
        }

        return view('errors::'.$view, ['exception' => $exception])->render();
    }

    public static function errorViews(): array
    {
        return [
            'kode 401' => ['401', 401, 'Perlu masuk terlebih dahulu'],
            'kode 403' => ['403', 403, 'Akses tidak diizinkan'],
            'kode 404' => ['404', 404, 'Halaman tidak ditemukan'],
            'kode 413' => ['413', 413, 'File terlalu besar'],
            'kode 419' => ['419', 419, 'Sesi sudah berakhir'],
            'kode 429' => ['429', 429, 'Terlalu banyak percobaan'],
            'kode 500' => ['500', 500, 'Terjadi kesalahan pada server'],
            'kode 503' => ['503', 503, 'Sedang dalam pemeliharaan'],
            '4xx (405)' => ['4xx', 405, 'Permintaan tidak dapat diproses'],
            '5xx (502)' => ['5xx', 502, 'Terjadi kesalahan pada server'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errorViews')]
    public function test_every_error_page_uses_the_themed_shell(string $view, int $status, string $title)
    {
        $exception = $status === 413 ? new PostTooLargeException('') : new HttpException($status);
        $html = $this->render($view, $exception);

        $this->assertStringContainsString('<body class="thm">', $html);
        $this->assertStringContainsString('class="thm-auth thm-c"', $html);
        $this->assertStringContainsString('css/dashboard.css', $html);
        $this->assertStringContainsString('css/theme.css', $html);
        $this->assertStringContainsString('asse/js/night-mode.js', $html);
        $this->assertStringContainsString('<h1 class="thm-auth__title">'.$title.'</h1>', $html);
        $this->assertStringContainsString('Kode '.$status, $html);
        $this->assertStringContainsString('<title>'.$title.' | '.e(config('app.name')).'</title>', $html);
        // Template stylesheets/scripts of the old error layout are gone.
        foreach (['asse/css/style.css', 'semantic.min', 'owl.carousel', 'coming_soon', 'title_404', 'fonts.googleapis.com/css?family=Nunito', 'http://fonts.googleapis.com'] as $old) {
            $this->assertStringNotContainsString($old, $html, $old);
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errorViews')]
    public function test_a_guest_is_sent_to_the_landing_page_and_a_logged_in_user_to_the_dashboard(string $view, int $status, string $title)
    {
        $exception = $status === 413 ? new PostTooLargeException('') : new HttpException($status);

        $guest = $this->render($view, $exception);
        $this->assertStringContainsString('href="'.url('/').'" class="btn', $guest);
        $this->assertStringNotContainsString('href="'.url('dashboard').'"', $guest);

        $loggedIn = $this->render($view, $exception, 'user-id');
        $this->assertStringContainsString($title, $loggedIn);
        $this->assertStringContainsString('href="'.url('dashboard').'" class="btn', $loggedIn);
        $this->assertStringContainsString('Ke Dashboard', $loggedIn);
        $this->assertStringNotContainsString('href="'.url('login').'"', $loggedIn);
    }

    public function test_401_offers_the_login_page_to_a_guest()
    {
        $html = $this->render('401', new HttpException(401));

        $this->assertStringContainsString('<a href="'.url('login').'" class="btn btn-primary">Masuk</a>', $html);
    }

    public function test_413_and_419_put_the_back_button_first()
    {
        foreach (['413' => new PostTooLargeException('x'), '419' => new HttpException(419)] as $view => $exception) {
            $html = $this->render($view, $exception);
            $this->assertMatchesRegularExpression('/<button type="button" class="btn btn-primary" data-error-back hidden>Kembali ke halaman sebelumnya<\/button>/', $html, $view);
        }
    }

    public function test_419_explains_the_expired_session()
    {
        $this->assertStringContainsString('sesi Anda berakhir demi keamanan', $this->render('419', new HttpException(419)));
    }

    public function test_429_shows_the_wait_time_when_known()
    {
        $html = $this->render('429', new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => 42]));
        $this->assertStringContainsString('Tunggu sekitar 42 detik, lalu coba lagi.', $html);

        $html = $this->render('429', new HttpException(429));
        $this->assertStringContainsString('Tunggu sebentar, lalu coba lagi.', $html);
    }

    public function test_413_message_is_escaped()
    {
        $html = $this->render('413', new PostTooLargeException('<script>alert(1)</script>'));

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_error_pages_do_not_query_the_database()
    {
        DB::enableQueryLog();
        foreach (self::errorViews() as [$view, $status]) {
            $this->render($view, $status === 413 ? new PostTooLargeException('') : new HttpException($status));
        }

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_the_framework_views_that_extend_minimal_get_the_same_shell()
    {
        // 402 has no view in the application, so the framework's own view (errors::minimal) is used.
        $html = $this->render('402', new HttpException(402));

        $this->assertStringContainsString('<body class="thm">', $html);
        $this->assertStringContainsString('Kode 402', $html);
    }

    // ------------------------------------------------------------ real requests: status codes unchanged

    public function test_an_unknown_url_answers_404_with_the_themed_page()
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke Beranda');
    }

    public function test_a_404_inside_a_route_offers_the_dashboard_to_a_logged_in_user()
    {
        // master/survey/{action} is a matched route that aborts with 404: the session is open.
        $this->as($this->user('Admin'))->get('/master/survey/index')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('href="'.url('dashboard').'" class="btn btn-primary">Ke Dashboard', false);
    }

    // Owner decision (option C): an unknown URL and a 413 are rendered before the session
    // middleware runs, so they keep the landing-page button even for a logged-in user.
    public function test_an_unknown_url_keeps_the_landing_button_for_a_logged_in_user()
    {
        $this->as($this->user('Peserta'))->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('href="'.url('/').'" class="btn btn-primary">Ke Beranda', false)
            ->assertDontSee('href="'.url('dashboard').'"', false);
    }

    public function test_a_413_keeps_its_status_and_the_landing_button_for_guest_and_logged_in_user()
    {
        $server = ['CONTENT_LENGTH' => (string) (1024 * 1024 * 1024 * 4)];

        $this->call('POST', '/ticket/store', [], [], [], $server)
            ->assertStatus(413)
            ->assertSee('File terlalu besar')
            ->assertSee('Ke Beranda');

        $this->as($this->user('Peserta'))->call('POST', '/ticket/store', [], [], [], $server)
            ->assertStatus(413)
            ->assertSee('Ke Beranda')
            ->assertDontSee('href="'.url('dashboard').'"', false);
    }

    public function test_a_forbidden_page_answers_403_with_a_dashboard_button()
    {
        $this->as($this->user('Peserta'))->get('/setting/app/index')
            ->assertForbidden()
            ->assertSee('Akses tidak diizinkan')
            ->assertSee('href="'.url('dashboard').'"', false);
    }

    public function test_a_post_only_route_answers_405_with_the_fallback_page()
    {
        $this->get('/register/delete')
            ->assertStatus(405)
            ->assertSee('Kode 405')
            ->assertSee('Permintaan tidak dapat diproses');
    }

    public function test_the_rate_limit_answers_429_with_the_wait_time()
    {
        config(['rate_limit.landing_per_minute' => 1]);

        $this->get('/')->assertOk();
        $this->get('/')
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan')
            ->assertSee('Tunggu sekitar');
    }
}
