<?php

namespace App\Services\Siasn;

use App\Services\Settings\AppCredentials;
use Illuminate\Support\Facades\Http;

/**
 * Employee lookup by NIP on the SIASN gateway, with the application's own
 * service account. Used by the "Search" button of the Pengawas registration
 * (ApiController::getEmployee) and by the server-side re-check on submit
 * (RegisterController).
 *
 * - The NIP must be exactly 18 digits and is URL-encoded into the path, so a
 *   request can never reach another gateway endpoint.
 * - Redirects are not followed and only HTTPS is allowed: the bearer token is
 *   only ever sent to the configured SIASN host.
 * - The credential set (Pengaturan -> SIASN or env) is resolved once per lookup,
 *   so the login and the employee request always use the same base URL.
 */
class EmployeeLookup
{
    public const NIP_PATTERN = '/^[0-9]{18}$/';

    public const ERROR_AUTH = 'auth';
    public const ERROR_INVALID_NIP = 'invalid_nip';
    public const ERROR_NOT_FOUND = 'not_found';
    public const ERROR_REQUEST = 'request';

    /** @var array|null credential set of the lookup in progress (AppCredentials::siasn()) */
    protected $credentials;

    public static function isValidNip($nip): bool
    {
        return is_string($nip) && preg_match(self::NIP_PATTERN, $nip) === 1;
    }

    /**
     * @return array{status: string, data?: array, error?: string}
     *   status OK with data (nip, name, position, email, work_unit_name), or
     *   status ERROR with one of the ERROR_* codes.
     */
    public function find($nip): array
    {
        if (!self::isValidNip($nip)) {
            return ['status' => 'ERROR', 'error' => self::ERROR_INVALID_NIP];
        }

        $this->credentials = app(AppCredentials::class)->siasn();

        try {
            $token = $this->accessToken();
            if ($token === null) {
                return ['status' => 'ERROR', 'error' => self::ERROR_AUTH];
            }

            $response = Http::acceptJson()
                ->withToken($token)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_PROTOCOLS => CURLPROTO_HTTPS],
                ])
                ->connectTimeout((int) config('services.http.connect_timeout'))
                ->timeout((int) config('services.http.timeout'))
                ->get(SiasnGateway::endpoint($this->credentials['base_url']).'gateway/api/v2/employee/'.rawurlencode($nip));

            $employee = $response->json('data');
        } catch (\Throwable $e) {
            return ['status' => 'ERROR', 'error' => self::ERROR_REQUEST];
        }

        if (!is_array($employee) || !array_key_exists('nip', $employee)) {
            return ['status' => 'ERROR', 'error' => self::ERROR_NOT_FOUND];
        }

        return [
            'status' => 'OK',
            'data' => [
                'nip' => $employee['nip'] ?? null,
                'name' => $employee['namalengkap'] ?? null,
                'position' => $employee['jabatan']['nama_jabatan'] ?? null,
                'email' => $employee['email'] ?? null,
                'work_unit_name' => $employee['satker']['satker_top_nama'] ?? null,
            ],
        ];
    }

    /**
     * Partly hidden email for the registration form ("ab***@domain"): enough for
     * the employee to recognise the address the OTP will go to, without handing
     * the full address to anyone who knows a NIP.
     */
    public static function maskEmail($email): ?string
    {
        if (!is_string($email) || !str_contains($email, '@')) {
            return null;
        }
        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_strlen($local) > 2 ? 2 : 1;

        return mb_substr($local, 0, $visible).'***@'.$domain;
    }

    /** Gateway login with the credential set of this lookup (overridden in tests). */
    protected function accessToken(): ?string
    {
        $auth = authenticateSiasn($this->credentials);
        if (($auth['status'] ?? null) !== 'OK' || empty($auth['access_token']) || !is_string($auth['access_token'])) {
            return null;
        }

        return $auth['access_token'];
    }
}
