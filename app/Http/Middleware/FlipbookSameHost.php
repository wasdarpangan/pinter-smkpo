<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The PDF viewer (/pdf?url=..., package wai/flipbook) only opens files of this
 * application. A URL of another host would make the package fetch it from the
 * server side, which is not needed and could be abused to reach internal
 * addresses (SSRF).
 */
class FlipbookSameHost
{
    public function handle(Request $request, Closure $next)
    {
        $url = $request->query('url');
        if ($url !== null) {
            $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
            $allowed = array_filter([$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);
            if (!is_string($host) || !in_array(strtolower($host), array_map('strtolower', $allowed), true)) {
                abort(404);
            }
        }

        return $next($request);
    }
}
