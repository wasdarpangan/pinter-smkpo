<?php

namespace App\Services\Settings;

use App\Models\Apps;
use App\Services\Otp\EmailChannel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Credentials that exist both in the environment and in Pengaturan (tabel apps):
 * WatZap, SMTP and SIASN. Rule: the values saved by Super Admin win when they are filled
 * (decrypted, cached in Redis for 60 minutes); otherwise the environment is used.
 *
 * Each credential set comes from one source only, never mixed: an env API key is
 * never paired with a number key from the database.
 */
class AppCredentials
{
    public const SOURCE_ENV = 'env';
    public const SOURCE_DATABASE = 'database';

    private const CACHE_APPS = 'apps';
    private const CACHE_WATZAP_NUMBER_KEY = 'watzap_number_key';

    /** @var AppSettingCache */
    private $cache;

    /** @var array|null decrypted credential columns of the apps table, memoized */
    private $stored;

    /** @var array<string, string|null> number key per env API key fingerprint, memoized */
    private $envNumberKeys = [];

    /** @var bool */
    private $mailApplied = false;

    /** @var array|null resolved SIASN set, memoized so login and lookup share one base URL */
    private $siasn;

    public function __construct(AppSettingCache $cache)
    {
        $this->cache = $cache;
    }

    /**
     * Active WatZap credentials, or null when neither source has an API key.
     * The API key saved in Pengaturan wins; WATZAP_API_KEY is used when it is empty.
     *
     * With the env API key the number key is the first license returned by
     * "checking_key" for that key (cached); with the database key it is the saved one.
     *
     * @return array{api_key: string, number_key: string|null, source: string}|null
     */
    public function watzap(bool $withNumberKey = true): ?array
    {
        // Trimmed here once, so validate_number, send_message and the status checks
        // all send identical keys (old or directly edited rows may carry spaces).
        $stored = $this->stored();
        $apiKey = trim((string) ($stored['api_key_watzap'] ?? ''));
        if ($apiKey !== '') {
            $numberKey = trim((string) ($stored['number_key_watzap'] ?? ''));

            return [
                'api_key' => $apiKey,
                'number_key' => $numberKey !== '' ? $numberKey : null,
                'source' => self::SOURCE_DATABASE,
            ];
        }

        $envKey = trim((string) config('whatsapp.api_key'));
        if ($envKey === '') {
            return null;
        }

        return [
            'api_key' => $envKey,
            'number_key' => $withNumberKey ? $this->envNumberKey($envKey) : null,
            'source' => self::SOURCE_ENV,
        ];
    }

    public function watzapSource(): ?string
    {
        return $this->watzap(false)['source'] ?? null;
    }

    /** WatZap "checking_key" response for an API key (kept here so tests can stub the gateway). */
    public function checkingKey(?string $apiKey)
    {
        return getStatusDevice($apiKey);
    }

    /**
     * The WatZap license (sender number) the active credentials send with, picked from
     * a "checking_key" response. The only place a license is chosen, so number check,
     * status indicators and send_message always talk about the same number.
     *
     * - env API key: the first license;
     * - saved API key: the license whose key equals the saved number key. When the
     *   account has no such license it counts as not connected (never the first one).
     *
     * @param array|null $credentials result of watzap(); the active credentials when omitted
     * @return array|null the license (key, wa_number, is_connected, ...) or null
     */
    public function activeLicense($checkingKeyResponse, ?array $credentials = null): ?array
    {
        $licenses = $checkingKeyResponse['data']['licenses_key'] ?? null;
        if (!is_array($licenses) || $licenses === []) {
            return null;
        }

        $credentials = $credentials ?? $this->watzap(false);
        if (($credentials['source'] ?? null) === self::SOURCE_ENV) {
            return is_array($licenses[0] ?? null) ? $licenses[0] : null;
        }

        $numberKey = trim((string) ($credentials['number_key'] ?? ''));
        if ($numberKey !== '') {
            foreach ($licenses as $license) {
                if (is_array($license) && is_scalar($license['key'] ?? null) && hash_equals($numberKey, trim((string) $license['key']))) {
                    return $license;
                }
            }
        }

        Log::warning('Number key WatZap tersimpan tidak ditemukan pada akun WatZap untuk API key tersimpan.');

        return null;
    }

    /**
     * SMTP resolution: when Host Mail is filled in Pengaturan, host/port/username/
     * password come from the database (an empty port falls back to MAIL_PORT);
     * otherwise MAIL_HOST and friends from the environment are used. Mailer,
     * encryption and sender (MAIL_MAILER, MAIL_ENCRYPTION, MAIL_FROM_*) always come
     * from the environment.
     *
     * Runs once per request/job; the env values are kept in config('mail.env_smtp')
     * so a long-running worker can switch back when the saved values are cleared.
     */
    public function applyMailFallback(): void
    {
        if ($this->mailApplied) {
            return;
        }
        $this->mailApplied = true;

        if (!config()->has('mail.env_smtp')) {
            config(['mail.env_smtp' => (array) config('mail.mailers.smtp')]);
        }
        $env = (array) config('mail.env_smtp');

        $stored = $this->stored();
        $smtp = $env;
        if (trim((string) ($stored['host_mail'] ?? '')) !== '') {
            $smtp['host'] = (string) $stored['host_mail'];
            if (($stored['port_mail'] ?? '') !== '' && $stored['port_mail'] !== null) {
                $smtp['port'] = (int) $stored['port_mail'];
            }
            $smtp['username'] = $stored['user_mail'] ?? null;
            $smtp['password'] = $stored['password_mail'] ?? null;
            $source = self::SOURCE_DATABASE;
        } elseif (trim((string) ($env['host'] ?? '')) !== '') {
            $source = self::SOURCE_ENV;
        } else {
            $source = null;
        }

        if ($smtp !== (array) config('mail.mailers.smtp')) {
            config(['mail.mailers.smtp' => $smtp]);
            Mail::purge('smtp');
        }
        config(['mail.settings_source' => $source]);
    }

    /**
     * The SMTP mailer configuration currently in use (after applyMailFallback()),
     * or null when SMTP is not configured. Used to send a notice through the
     * previous SMTP after the SMTP credentials were changed.
     */
    public function activeSmtp(): ?array
    {
        return $this->mailSource() === null ? null : (array) config('mail.mailers.smtp');
    }

    public function mailSource(): ?string
    {
        $this->applyMailFallback();

        return config('mail.settings_source');
    }

    /**
     * The SIASN set in use: base URL, username, password and their source. The single
     * place SIASN credentials are chosen (login, employee lookup, Pengaturan status).
     *
     * - Pengaturan counts only when username AND password are both filled (after trim).
     *   Then both come from Pengaturan, and the base URL too when it is filled there;
     *   an empty base URL in Pengaturan falls back to SIASN_BASE_URL / the config default.
     * - Otherwise the whole set comes from the environment (SIASN_BASE_URL,
     *   SIASN_USERNAME, SIASN_PASSWORD); a base URL saved in Pengaturan is never paired
     *   with env credentials.
     * - Neither complete: source null ("Belum dikonfigurasi"); base_url still holds the
     *   env/default address and username/password are null.
     *
     * A failed SIASN response never switches the source. Memoized per request/job,
     * so the login and the employee lookup of one process use the same base URL.
     *
     * @return array{base_url: string, username: string|null, password: string|null, source: string|null}
     */
    public function siasn(): array
    {
        if ($this->siasn !== null) {
            return $this->siasn;
        }

        $envBaseUrl = trim((string) config('siasn.base_url'));
        $stored = $this->stored();
        $storedUsername = trim((string) ($stored['siasn_username'] ?? ''));
        $storedPassword = (string) ($stored['siasn_password'] ?? '');

        if ($storedUsername !== '' && trim($storedPassword) !== '') {
            $storedBaseUrl = trim((string) ($stored['siasn_base_url'] ?? ''));

            return $this->siasn = [
                'base_url' => $storedBaseUrl !== '' ? $storedBaseUrl : $envBaseUrl,
                'username' => $storedUsername,
                'password' => $storedPassword,
                'source' => self::SOURCE_DATABASE,
            ];
        }

        $envUsername = trim((string) config('siasn.username'));
        $envPassword = (string) config('siasn.password');
        $envComplete = $envUsername !== '' && trim($envPassword) !== '';

        return $this->siasn = [
            'base_url' => $envBaseUrl,
            'username' => $envComplete ? $envUsername : null,
            'password' => $envComplete ? $envPassword : null,
            'source' => $envComplete ? self::SOURCE_ENV : null,
        ];
    }

    public function siasnSource(): ?string
    {
        return $this->siasn()['source'];
    }

    /**
     * Call after Super Admin saved Pengaturan App/Whatsapp/SIASN so the next request uses
     * the new values instead of waiting for the cache TTL.
     *
     * @return bool false when a Redis could not be cleared (old values may stay up to 60 minutes)
     */
    public function forget(): bool
    {
        $this->stored = null;
        $this->siasn = null;
        $this->envNumberKeys = [];
        $this->mailApplied = false;
        EmailChannel::forgetAvailability();

        return $this->cache->forget([self::CACHE_APPS, self::CACHE_WATZAP_NUMBER_KEY]);
    }

    /** Decrypted credential columns of the apps table (Redis first, then the database). */
    private function stored(): array
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        $cached = $this->cache->get(self::CACHE_APPS);
        if ($cached !== null) {
            return $this->stored = $cached;
        }

        try {
            $apps = Apps::first();
        } catch (\Throwable $throwable) {
            Log::warning('Pengaturan aplikasi tidak dapat dibaca dari database.', ['info' => substr($throwable->getMessage(), 0, 80)]);

            return [];
        }

        $this->stored = [
            'host_mail' => $apps->host_mail ?? null,
            'port_mail' => $apps->port_mail ?? null,
            'user_mail' => $apps->user_mail ?? null,
            'password_mail' => $apps->password_mail ?? null,
            'api_key_watzap' => $apps->api_key_watzap ?? null,
            'number_key_watzap' => $apps->number_key_watzap ?? null,
            'siasn_base_url' => $apps->siasn_base_url ?? null,
            'siasn_username' => $apps->siasn_username ?? null,
            'siasn_password' => $apps->siasn_password ?? null,
        ];
        $this->cache->put(self::CACHE_APPS, $this->stored);

        return $this->stored;
    }

    private function envNumberKey(string $apiKey): ?string
    {
        $fingerprint = hash('sha256', $apiKey);
        if (array_key_exists($fingerprint, $this->envNumberKeys)) {
            return $this->envNumberKeys[$fingerprint];
        }

        // The entry remembers which API key it belongs to, so rotating
        // WATZAP_API_KEY never reuses the number key of the old one.
        $cached = $this->cache->get(self::CACHE_WATZAP_NUMBER_KEY);
        if (($cached['fingerprint'] ?? null) === $fingerprint && ($cached['number_key'] ?? '') !== '') {
            return $this->envNumberKeys[$fingerprint] = (string) $cached['number_key'];
        }

        $license = $this->activeLicense($this->checkingKey($apiKey), ['source' => self::SOURCE_ENV]);
        $numberKey = $license['key'] ?? null;
        $numberKey = is_scalar($numberKey) && (string) $numberKey !== '' ? (string) $numberKey : null;

        if ($numberKey !== null) {
            $this->cache->put(self::CACHE_WATZAP_NUMBER_KEY, ['fingerprint' => $fingerprint, 'number_key' => $numberKey]);
        }

        return $this->envNumberKeys[$fingerprint] = $numberKey;
    }
}
