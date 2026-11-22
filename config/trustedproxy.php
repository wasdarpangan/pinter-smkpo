<?php

/*
|--------------------------------------------------------------------------
| Trusted reverse proxies
|--------------------------------------------------------------------------
|
| Requests coming from these addresses may carry the visitor's real IP in
| the X-Forwarded-For header. Only that header is trusted (see
| App\Http\Middleware\TrustProxies), so host, port and scheme are never
| taken from client-controllable headers.
|
| The real IP is used by per-IP rate limits, the activity log and the visit
| statistics. Without a trusted proxy, every visitor behind a reverse proxy
| would appear as the proxy's IP and share a single rate-limit bucket.
|
| Default: loopback and private networks, which covers a reverse proxy on the
| same host or in the same Docker/internal network. Override with
| TRUSTED_PROXIES (comma-separated IPs or CIDR ranges), ideally narrowed to
| the exact proxy address. An empty value trusts no proxy.
|
| Security: the application port must only be reachable through the proxy.
| A client that can reach it directly from a trusted network could forge
| X-Forwarded-For. Avoid "*" (trust any caller) for the same reason.
|
*/

return [
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'),

    /*
    | Opt-in: also trust X-Forwarded-Proto from the proxies above, so links
    | follow the scheme the visitor really used (https behind a TLS-terminating
    | proxy, http through a local SSH tunnel). Off by default: enable it only
    | where the same app is reached both ways. X-Forwarded-Host and -Port stay
    | untrusted.
    */
    'trust_forwarded_proto' => (bool) env('TRUSTED_PROXY_FORWARDED_PROTO', false),
];
