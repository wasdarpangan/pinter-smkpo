<?php

namespace App\Services\Siasn;

use App\Services\Settings\AppCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Login to the SIASN gateway (gateway/api/v2/auth/login) with one credential set:
 * the active one from AppCredentials::siasn(), or the unsaved values of the
 * "Tes koneksi" button in Pengaturan -> SIASN.
 *
 * - Credentials travel in the JSON body, never in the URL, so they do not end up
 *   in web server, proxy or gateway access logs.
 * - HTTPS only (also enforced on the cURL handle) and redirects are not followed,
 *   so the password is never sent in clear text or re-sent to another host.
 * - A base URL coming with credentials saved in Pengaturan must also pass the
 *   SiasnBaseUrl rules (no loopback, link-local, Docker service names, ...), in
 *   case the column was edited directly in the database.
 */
class SiasnGateway
{
    public const LOGIN_PATH = 'gateway/api/v2/auth/login';

    public const RESULT_OK = 'ok';
    public const RESULT_NOT_CONFIGURED = 'not_configured';
    public const RESULT_INVALID_URL = 'invalid_url';
    public const RESULT_UNREACHABLE = 'unreachable';
    public const RESULT_REJECTED = 'rejected';

    /** Base URL with exactly one trailing slash, ready for an API path. */
    public static function endpoint(string $baseUrl): string
    {
        return rtrim(trim($baseUrl), '/').'/';
    }

    /**
     * @param array{base_url: string, username: string|null, password: string|null, source: string|null} $credentials
     * @return array{result: string, token?: string} token only when result is RESULT_OK
     */
    public function login(array $credentials): array
    {
        $username = (string) ($credentials['username'] ?? '');
        $password = (string) ($credentials['password'] ?? '');
        if (trim($username) === '' || trim($password) === '') {
            return ['result' => self::RESULT_NOT_CONFIGURED];
        }

        $baseUrl = (string) ($credentials['base_url'] ?? '');
        if (!$this->isSendable($baseUrl, $credentials['source'] ?? null)) {
            return ['result' => self::RESULT_INVALID_URL];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_PROTOCOLS => CURLPROTO_HTTPS],
                ])
                ->connectTimeout((int) config('services.http.connect_timeout'))
                ->timeout((int) config('services.http.timeout'))
                ->post(self::endpoint($baseUrl).self::LOGIN_PATH, [
                    'username' => $username,
                    'password' => $password,
                ]);
        } catch (\Throwable $throwable) {
            // Exception class only: the message may carry the URL or request details.
            Log::warning('Login SIASN tidak dapat terhubung.', ['exception' => get_class($throwable)]);

            return ['result' => self::RESULT_UNREACHABLE];
        }

        $token = $response->json('access_token');
        if ($response->successful() && $response->json('status') === 'OK' && is_string($token) && $token !== '') {
            return ['result' => self::RESULT_OK, 'token' => $token];
        }

        return ['result' => self::RESULT_REJECTED];
    }

    /**
     * Every set must use https://; a set from Pengaturan must also pass all
     * SiasnBaseUrl rules.
     */
    private function isSendable(string $baseUrl, ?string $source): bool
    {
        if (stripos(trim($baseUrl), 'https://') !== 0) {
            Log::warning('Base URL SIASN bukan https://, login tidak dikirim.', ['source' => $source]);

            return false;
        }

        if ($source === AppCredentials::SOURCE_DATABASE && !SiasnBaseUrl::isAllowed($baseUrl)) {
            Log::warning('Base URL SIASN di Pengaturan tidak memenuhi aturan, login tidak dikirim.');

            return false;
        }

        return true;
    }
}
