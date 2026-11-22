<?php

namespace App\Support;

use App\Services\Privacy\TermsConsent;

/**
 * Public URLs for search engines (canonical, Open Graph, sitemap.xml, robots.txt).
 *
 * Every URL is built from config('app.url'), never from the incoming request, so
 * the Host header, query string or an "index.php" in the path cannot change it,
 * and a deployment under a sub-path (APP_URL=https://host/pintersmkpo) yields
 * https://host/pintersmkpo/... everywhere.
 */
class Seo
{
    /** Paths of the pages that may be indexed (relative to APP_URL). */
    public const INDEXABLE_PATHS = ['', 'syarat-ketentuan', 'kebijakan-privasi'];

    /**
     * Paths that must not be crawled, relative to APP_URL. Only meaningful when
     * robots.txt is read, i.e. when APP_URL is the root of a host.
     */
    public const DISALLOWED_PATHS = ['storage/sharing/', 'files/', 'materi/', 'register/', 'password/'];

    /** APP_URL without a trailing slash, e.g. "https://host/pintersmkpo". */
    public static function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    /**
     * Absolute URL of a path under APP_URL. The home page ("") ends with "/" so
     * it is the same URL for a root and a sub-path deployment ("https://host/"
     * and "https://host/pintersmkpo/").
     */
    public static function url(string $path = ''): string
    {
        return self::base().'/'.ltrim($path, '/');
    }

    /** Path part of APP_URL ("" or "/pintersmkpo"), used to prefix robots.txt rules. */
    public static function basePath(): string
    {
        return rtrim((string) parse_url(self::base(), PHP_URL_PATH), '/');
    }

    /**
     * Entries of sitemap.xml: absolute URL and last modification date (Y-m-d).
     * The legal pages change only with a new version, so their date is the
     * effective date of the current version; the landing page uses the date its
     * template was last changed (deployed).
     *
     * @return array<int, array{loc: string, lastmod: ?string}>
     */
    public static function sitemapEntries(): array
    {
        $legalDate = self::validDate(TermsConsent::effectiveDate());
        $landingTemplate = resource_path('views/landing/index.blade.php');
        $landingDate = is_file($landingTemplate) ? date('Y-m-d', (int) filemtime($landingTemplate)) : null;

        return [
            ['loc' => self::url(''), 'lastmod' => $landingDate],
            ['loc' => self::url('syarat-ketentuan'), 'lastmod' => $legalDate],
            ['loc' => self::url('kebijakan-privasi'), 'lastmod' => $legalDate],
        ];
    }

    /** Contents of robots.txt, with every path under the APP_URL path. */
    public static function robotsTxt(): string
    {
        $prefix = self::basePath();
        $lines = ['User-agent: *'];

        foreach (self::DISALLOWED_PATHS as $path) {
            $lines[] = 'Disallow: '.$prefix.'/'.$path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.self::url('sitemap.xml');

        return implode("\n", $lines)."\n";
    }

    private static function validDate(string $date): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;
    }
}
