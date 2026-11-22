<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Response;

/**
 * sitemap.xml and robots.txt, generated from APP_URL (see App\Support\Seo) so
 * both carry absolute URLs that match the deployment, including a sub-path.
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', ['entries' => Seo::sitemapEntries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response(Seo::robotsTxt(), 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
