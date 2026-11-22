<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * SEO & indexing: noindex on non-content pages, canonical/Open Graph/sitemap/
 * robots.txt built from APP_URL (including a sub-path deployment), lang="id",
 * and the Nginx X-Robots-Tag for the "Informasi SMKPO" files.
 */
class SeoIndexingTest extends TestCase
{
    use RefreshDatabase;

    private const SUBPATH_URL = 'https://peredaranpangan.pom.go.id/pintersmkpo';

    private const NOINDEX = '<meta name="robots" content="noindex, nofollow">';

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', function () {
            return true;
        });

        config([
            'app.env' => 'local',
            'app.url' => self::SUBPATH_URL,
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '',
            // No Redis: the landing page statistics fall back to the database.
            'database.redis.otp_upstash.url' => '',
            'database.redis.otp_local.host' => '',
        ]);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'Peserta',
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
        ], $attributes))->fresh();
    }

    private function loggedInAs(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    // ------------------------------------------------------------ noindex

    public static function nonContentPages(): array
    {
        return [
            'login' => ['/login'],
            'daftar' => ['/register'],
            'lupa password' => ['/password/reset'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nonContentPages')]
    public function test_auth_pages_are_noindex_and_in_indonesian(string $url)
    {
        $this->get($url)
            ->assertOk()
            ->assertSee(self::NOINDEX, false)
            ->assertSee('<html lang="id">', false)
            ->assertDontSee('rel="canonical"', false);
    }

    public function test_the_password_otp_page_is_noindex()
    {
        $this->withSession(['reset_phone' => '081234567890'])
            ->get('/password/confirm_otp')
            ->assertOk()
            ->assertSee(self::NOINDEX, false);
    }

    public function test_the_terms_consent_page_is_noindex()
    {
        $user = $this->user(['terms_version' => null, 'terms_accepted_at' => null]);

        $this->loggedInAs($user)
            ->get('/persetujuan-syarat-ketentuan')
            ->assertOk()
            ->assertSee(self::NOINDEX, false)
            ->assertDontSee('rel="canonical"', false);
    }

    public function test_the_registration_success_page_is_noindex()
    {
        $html = view('auth.register_success')->render();

        $this->assertStringContainsString(self::NOINDEX, $html);
        $this->assertStringContainsString('<html lang="id">', $html);
    }

    public function test_an_unknown_url_answers_a_noindex_404_page()
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee(self::NOINDEX, false)
            ->assertSee('<html lang="id">', false);
    }

    public function test_an_error_code_without_its_own_view_uses_the_noindex_fallback()
    {
        // GET on a POST-only route: 405, which has no dedicated view.
        $this->get('/register/delete')
            ->assertStatus(405)
            ->assertSee(self::NOINDEX, false)
            ->assertSee('<html lang="id">', false)
            ->assertSee('Permintaan tidak dapat diproses');
    }

    public static function errorViews(): array
    {
        return array_map(fn ($code) => [$code], [
            '401', '403', '404', '413', '419', '429', '500', '503',
            // Codes without their own view (e.g. 405, 502) fall back to errors::4xx / errors::5xx.
            '4xx', '5xx',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errorViews')]
    public function test_every_error_page_is_noindex_and_in_indonesian(string $code)
    {
        // The "errors::" namespace is registered by the exception handler when it renders.
        (new \Illuminate\Foundation\Exceptions\RegisterErrorViewPaths)();

        $exception = new \Symfony\Component\HttpKernel\Exception\HttpException(is_numeric($code) ? (int) $code : ($code === '4xx' ? 405 : 502));
        $html = view('errors::'.$code, ['exception' => $exception])->render();

        $this->assertStringContainsString(self::NOINDEX, $html);
        $this->assertStringContainsString('<html lang="id">', $html);
    }

    public function test_pages_after_login_are_noindex_as_an_extra_layer()
    {
        $user = $this->user(['terms_version' => config('privacy.terms.version'), 'terms_accepted_at' => now()]);

        $this->loggedInAs($user)
            ->get('/profile/index')
            ->assertOk()
            ->assertSee(self::NOINDEX, false)
            ->assertSee('<html lang="id">', false);
    }

    public function test_every_layout_declares_indonesian()
    {
        foreach (glob(resource_path('views/layouts/*.blade.php')) as $layout) {
            $source = file_get_contents($layout);
            if (str_contains($source, '<html')) {
                $this->assertStringContainsString('<html lang="id">', $source, basename($layout));
            }
        }

        foreach (glob(resource_path('views/errors/*.blade.php')) as $view) {
            $this->assertStringNotContainsString('lang="en"', file_get_contents($view), basename($view));
        }
    }

    // ------------------------------------------------------------ indexable pages + canonical

    public static function indexablePages(): array
    {
        return [
            'landing' => ['/', self::SUBPATH_URL.'/'],
            'syarat & ketentuan' => ['/syarat-ketentuan', self::SUBPATH_URL.'/syarat-ketentuan'],
            'kebijakan privasi' => ['/kebijakan-privasi', self::SUBPATH_URL.'/kebijakan-privasi'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('indexablePages')]
    public function test_content_pages_stay_indexable_with_a_canonical_from_app_url(string $url, string $canonical)
    {
        $this->get($url.'?utm_source=spam&page=2')
            ->assertOk()
            ->assertDontSee('name="robots"', false)
            ->assertSee('<html lang="id">', false)
            ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertDontSee('index.php', false)
            ->assertDontSee('utm_source', false);
    }

    public function test_the_canonical_ignores_the_request_host()
    {
        // Even if the request arrives on another host (staging alias, IP, forged Host header).
        $this->get('http://10.0.0.5:8000/syarat-ketentuan')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::SUBPATH_URL.'/syarat-ketentuan">', false);
    }

    public function test_a_root_deployment_gets_root_canonicals()
    {
        config(['app.url' => 'https://smkpo.example.test/']);

        $this->get('/')->assertSee('<link rel="canonical" href="https://smkpo.example.test/">', false);
        $this->get('/kebijakan-privasi')->assertSee('<link rel="canonical" href="https://smkpo.example.test/kebijakan-privasi">', false);
    }

    // ------------------------------------------------------------ Open Graph

    public function test_the_landing_page_has_open_graph_tags_matching_the_canonical()
    {
        $name = e(config('app.name'));

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:locale" content="id_ID">', false)
            ->assertSee('<meta property="og:title" content="'.$name.' | Pembelajaran Keamanan Pangan Olahan">', false)
            ->assertSee('<meta property="og:description" content="'.$name.': pembelajaran daring', false)
            ->assertSee('<meta property="og:url" content="'.self::SUBPATH_URL.'/">', false)
            ->assertSee('<meta property="og:image" content="'.self::SUBPATH_URL.'/img/smkpo.png">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        $this->assertFileExists(public_path('img/smkpo.png'));
    }

    // ------------------------------------------------------------ sitemap.xml

    public function test_the_sitemap_lists_only_the_public_pages_with_absolute_urls()
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'sitemap.xml must be well-formed XML');
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getNamespaces()['']);

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $url->lastmod);
        }

        $this->assertSame([
            self::SUBPATH_URL.'/',
            self::SUBPATH_URL.'/syarat-ketentuan',
            self::SUBPATH_URL.'/kebijakan-privasi',
        ], $locs);

        $legal = $xml->xpath('//*[local-name()="loc"][contains(., "syarat-ketentuan")]/../*[local-name()="lastmod"]');
        $this->assertSame(config('privacy.terms.effective_date'), (string) $legal[0]);

        foreach (['login', 'register', 'password', 'storage', 'dashboard', 'index.php'] as $private) {
            $this->assertStringNotContainsString($private, $response->getContent());
        }
    }

    public function test_the_sitemap_and_robots_do_not_start_a_session()
    {
        $this->get('/sitemap.xml')->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->get('/robots.txt')->assertOk()->assertCookieMissing(config('session.cookie'));
    }

    // ------------------------------------------------------------ robots.txt

    public function test_robots_txt_disallows_private_paths_under_the_app_url_path()
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame(implode("\n", [
            'User-agent: *',
            'Disallow: /pintersmkpo/storage/sharing/',
            'Disallow: /pintersmkpo/files/',
            'Disallow: /pintersmkpo/materi/',
            'Disallow: /pintersmkpo/register/',
            'Disallow: /pintersmkpo/password/',
            '',
            'Sitemap: '.self::SUBPATH_URL.'/sitemap.xml',
        ])."\n", $response->getContent());
    }

    public function test_robots_txt_for_a_root_deployment()
    {
        config(['app.url' => 'https://smkpo.example.test']);

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString("Disallow: /storage/sharing/\n", $content);
        $this->assertStringContainsString("Sitemap: https://smkpo.example.test/sitemap.xml\n", $content);
        $this->assertStringNotContainsString('Allow: /'."\n", $content);
    }

    public function test_no_static_robots_txt_shadows_the_generated_one()
    {
        // A file in public/ would be served by Nginx/Apache instead of the route.
        $this->assertFileDoesNotExist(public_path('robots.txt'));
        $this->assertFileDoesNotExist(public_path('sitemap.xml'));
    }

    // ------------------------------------------------------------ web server config

    public function test_nginx_sends_x_robots_tag_for_sharing_files_without_dropping_security_headers()
    {
        $conf = file_get_contents(base_path('docker/nginx/default.conf'));

        $this->assertMatchesRegularExpression('#map \$pinter_storage_uri \$pinter_x_robots_tag \{[^}]*~\^/storage/sharing/\s+"noindex, nofollow, noarchive";#', $conf);

        // The source variable is set from $uri in the /storage/ location and in its
        // nested *.php location, so it survives "error_page 404 /index.php" (a missing
        // sharing file still answers 404 with the header).
        preg_match('#location \^~ /storage/ \{(.*?)\n    \}#s', $conf, $storage);
        $this->assertSame(2, substr_count($storage[1], 'set $pinter_storage_uri $uri;'));
        $this->assertStringContainsString('uninitialized_variable_warn off;', $conf);
        $this->assertStringContainsString('add_header X-Robots-Tag $pinter_x_robots_tag always;', $conf);

        // add_header inside a location would stop the server-level security headers
        // from being inherited there, so only the server block may add headers.
        $server = substr($conf, strpos($conf, "\nserver {"));
        preg_match('/^\s*location\s/m', $server, $match, PREG_OFFSET_CAPTURE);
        $firstLocation = $match[0][1];
        $this->assertSame(6, preg_match_all('/^\s*add_header\s/m', substr($server, 0, $firstLocation)));
        $this->assertSame(0, preg_match_all('/^\s*add_header\s/m', substr($server, $firstLocation)));

        // robots.txt is answered by Laravel when no static file exists.
        $this->assertMatchesRegularExpression('#location = /robots\.txt\s*\{[^}]*try_files \$uri /index\.php\?\$query_string;#', $conf);
    }

    public function test_apache_htaccess_sends_x_robots_tag_for_sharing_files()
    {
        $htaccess = file_get_contents(public_path('.htaccess'));

        // REQUEST_URI for files that exist, the decoded THE_REQUEST for a missing file rewritten to index.php.
        $this->assertStringContainsString('<If "%{REQUEST_URI} =~ m#/storage/sharing/# || unescape(%{THE_REQUEST}) =~ m#^[A-Z]+ [^? ]*/storage/+sharing/#">', $htaccess);
        $this->assertStringContainsString('Header always set X-Robots-Tag "noindex, nofollow, noarchive"', $htaccess);
    }
}
