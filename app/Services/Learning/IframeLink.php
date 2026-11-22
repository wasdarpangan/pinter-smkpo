<?php

namespace App\Services\Learning;

/**
 * Link of an "iframe" learning material. It is loaded in every participant's
 * browser, so only a plain https URL is accepted (no javascript:, data:, http:
 * or credentials in the URL), optionally limited to the hosts in
 * config('content.iframe_allowed_hosts'). Used when the material is saved
 * (MasterDataController), when it is shown (mycourse/view/iframe) and by
 * `php artisan content:check-iframe-links` for materials saved earlier.
 */
class IframeLink
{
    public const MAX_LENGTH = 2000;

    /**
     * Null when the link may be used, otherwise the reason (Indonesian, for the admin).
     */
    public static function problem($link): ?string
    {
        if (!is_string($link) || trim($link) === '') {
            return 'Link wajib diisi!';
        }
        if (strlen($link) > self::MAX_LENGTH || preg_match('/[\x00-\x20\x7F]/', $link)) {
            return 'Link tidak valid!';
        }
        if (filter_var($link, FILTER_VALIDATE_URL) === false) {
            return 'Link harus berupa URL lengkap, contoh: https://www.youtube.com/embed/...';
        }

        $parts = parse_url($link);
        if (strtolower($parts['scheme'] ?? '') !== 'https') {
            return 'Link harus diawali https://';
        }
        if (isset($parts['user']) || isset($parts['pass']) || empty($parts['host'])) {
            return 'Link tidak valid!';
        }
        if (!self::hostAllowed(strtolower($parts['host']))) {
            return 'Host link tidak diizinkan. Host yang diizinkan: '.implode(', ', self::allowedHosts()).'.';
        }

        return null;
    }

    public static function isAllowed($link): bool
    {
        return self::problem($link) === null;
    }

    public static function allowedHosts(): array
    {
        return (array) config('content.iframe_allowed_hosts', []);
    }

    private static function hostAllowed(string $host): bool
    {
        $allowed = self::allowedHosts();
        if ($allowed === []) {
            return true;
        }
        foreach ($allowed as $entry) {
            if (str_starts_with($entry, '.')) {
                if ($host === substr($entry, 1) || str_ends_with($host, $entry)) {
                    return true;
                }
            } elseif ($host === $entry) {
                return true;
            }
        }

        return false;
    }
}
