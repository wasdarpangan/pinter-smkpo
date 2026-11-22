<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * Left null on purpose: the list comes from config/trustedproxy.php
     * (TRUSTED_PROXIES in .env), which the parent middleware reads.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * Only X-Forwarded-For is trusted, to obtain the visitor's real IP.
     * Host, port and scheme are deliberately not taken from forwarded headers:
     * many proxies pass a client-supplied X-Forwarded-Host through unchanged,
     * which would allow host header injection in generated URLs.
     *
     * @var int
     */
    protected $headers = Request::HEADER_X_FORWARDED_FOR;

    /**
     * Trusted headers for this request: X-Forwarded-For, plus X-Forwarded-Proto
     * only when TRUSTED_PROXY_FORWARDED_PROTO is enabled (see config/trustedproxy.php).
     *
     * @return int
     */
    protected function headers()
    {
        $trustedHeaders = parent::headers();

        if (config('trustedproxy.trust_forwarded_proto')) {
            $trustedHeaders |= Request::HEADER_X_FORWARDED_PROTO;
        }

        return $trustedHeaders;
    }
}
