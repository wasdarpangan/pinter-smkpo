<?php

namespace App\Services\Siasn;

/**
 * Rules for the SIASN base URL entered in Pengaturan -> SIASN. The SIASN password
 * is sent to this address, so it must not point back into the server itself.
 *
 * Allowed: an absolute https:// URL whose host is a domain name or an IP address,
 * including private network addresses (10.x, 172.16-31.x, 192.168.x), with an
 * optional port and path.
 *
 * Refused, because SIASN can never live there and the credentials could leak to
 * the application's own machine or cloud metadata:
 * - localhost (and *.localhost), loopback 127.0.0.0/8 and ::1;
 * - link-local / metadata 169.254.0.0/16 and fe80::/10;
 * - the unspecified address 0.0.0.0 (the whole 0.0.0.0/8 block) and ::;
 * - the internal Docker service names of this application: app, web, redis;
 * - numeric hosts that are not a plain dotted IPv4 (e.g. 2130706433, 0x7f.1,
 *   127.1), which cURL would still resolve to an IP address;
 * - user info (user:pass@), a query (?...) or a fragment (#...).
 */
class SiasnBaseUrl
{
    public const MAX_LENGTH = 255;

    private const DOCKER_SERVICE_NAMES = ['app', 'web', 'redis'];

    /**
     * @return string|null why the URL is refused (Indonesian, shown in the form), or null when allowed
     */
    public static function problem($url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return 'Base URL wajib diisi.';
        }

        $url = trim($url);
        if (strlen($url) > self::MAX_LENGTH) {
            return 'Base URL maksimal '.self::MAX_LENGTH.' karakter.';
        }

        // Whitespace, control characters or a backslash inside the URL are read
        // differently by different parsers: refuse them instead of guessing.
        if (preg_match('/[\s\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return 'Base URL tidak boleh memuat spasi atau karakter khusus.';
        }

        if (stripos($url, 'https://') !== 0) {
            return 'Base URL wajib diawali https://.';
        }

        if (str_contains($url, '?') || str_contains($url, '#')) {
            return 'Base URL tidak boleh memuat query (?) atau fragment (#).';
        }

        $authority = explode('/', substr($url, strlen('https://')), 2)[0];
        if (str_contains($authority, '@')) {
            return 'Base URL tidak boleh memuat username/password (user:pass@).';
        }

        $parts = parse_url($url);
        $host = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
        if ($host === '') {
            return 'Base URL tidak valid.';
        }

        return self::hostProblem(rtrim($host, '.'));
    }

    public static function isAllowed($url): bool
    {
        return self::problem($url) === null;
    }

    /**
     * Comparable form of a base URL: trimmed, scheme and host lowercase, exactly one
     * trailing slash (port and path kept as written). Used to decide whether two
     * base URLs point to the same SIASN.
     */
    public static function normalize(string $url): string
    {
        $url = trim($url);
        if (preg_match('#^([a-z][a-z0-9+.-]*://)([^/]*)(.*)$#i', $url, $match) === 1) {
            $url = strtolower($match[1]).strtolower($match[2]).$match[3];
        }

        return SiasnGateway::endpoint($url);
    }

    /**
     * Host (with the port when given) for Log Aktivitas, never the path or user info.
     * Null when the URL has no usable host.
     */
    public static function hostForLog(string $url): ?string
    {
        $parts = parse_url(trim($url));
        $host = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
        if ($host === '') {
            return null;
        }

        return isset($parts['port']) ? $host.':'.$parts['port'] : $host;
    }

    private static function hostProblem(string $host): ?string
    {
        $refused = 'Alamat ini tidak diizinkan untuk SIASN (localhost, loopback, link-local/metadata, 0.0.0.0, atau service internal aplikasi).';

        // IPv6 literal, written as [....] in a URL.
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $ip = substr($host, 1, -1);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                return 'Base URL tidak valid.';
            }

            return self::isRefusedIpv6($ip) ? $refused : null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return self::isRefusedIpv4($host) ? $refused : null;
        }

        // Looks numeric but is not a plain dotted IPv4 (decimal, octal, hex or
        // shortened forms): cURL may still turn it into an IP address.
        if (preg_match('/^[0-9.]+$/', $host) === 1 || preg_match('/(^|\.)0x[0-9a-f]*(\.|$)/', $host) === 1) {
            return 'Base URL tidak valid: tulis alamat IP dalam bentuk lengkap, misalnya 10.0.0.5.';
        }

        if (preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $host) !== 1) {
            return 'Base URL tidak valid: nama host tidak dikenali.';
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || in_array($host, self::DOCKER_SERVICE_NAMES, true)) {
            return $refused;
        }

        return null;
    }

    private static function isRefusedIpv4(string $ip): bool
    {
        $first = (int) explode('.', $ip)[0];
        $second = (int) explode('.', $ip)[1];

        return $first === 127          // loopback 127.0.0.0/8
            || $first === 0            // 0.0.0.0/8, includes 0.0.0.0
            || ($first === 169 && $second === 254); // link-local / metadata 169.254.0.0/16
    }

    private static function isRefusedIpv6(string $ip): bool
    {
        $binary = inet_pton($ip);
        if ($binary === false || strlen($binary) !== 16) {
            return true;
        }

        // ::ffff:a.b.c.d (IPv4-mapped) follows the IPv4 rules.
        if (substr($binary, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
            return self::isRefusedIpv4((string) inet_ntop(substr($binary, 12)));
        }

        // :: (unspecified) and ::1 (loopback).
        if (substr($binary, 0, 15) === str_repeat("\0", 15) && in_array(ord($binary[15]), [0, 1], true)) {
            return true;
        }

        // fe80::/10 (link-local).
        return ord($binary[0]) === 0xfe && (ord($binary[1]) & 0xc0) === 0x80;
    }
}
