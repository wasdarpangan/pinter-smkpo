<?php

namespace App\Services\Otp;

use App\Models\User;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Best-effort mirror of the stored OTP hash in Redis (dual write).
 *
 * The database stays authoritative for verification: a Redis outage or eviction
 * must never reject a code the database still accepts, so Redis is only written
 * (and cleared) alongside the database. The value is the same HMAC - never the
 * code - and the key carries no phone number or email.
 *
 * Connection order (per the agreed rule): Upstash (REDIS_HOST_FROM_URL) first,
 * then the local Redis (REDIS_HOST/REDIS_PORT/REDIS_PASSWORD), then none.
 */
class OtpRedisStore
{
    public const CONNECTION_UPSTASH = 'otp_upstash';
    public const CONNECTION_LOCAL = 'otp_local';

    public const ERROR_TIMEOUT = 'timeout';
    public const ERROR_AUTH = 'auth';
    public const ERROR_REFUSED = 'refused';
    public const ERROR_OTHER = 'other';

    /** @var string|null memoized connection name for this request */
    private $connectionName;

    /** @var bool */
    private $resolved = false;

    /**
     * Upstash hands out `rediss://` URLs, but Laravel 8 only maps the `tcp`/`tls`
     * schemes to a Predis scheme parameter, so TLS URLs are normalized here.
     */
    public static function normalizeTlsUrl($url): string
    {
        $url = (string) $url;

        if ($url === '') {
            return '';
        }

        // rediss:// is Upstash's spelling; Laravel 8 only maps tcp/tls schemes.
        $url = (string) preg_replace('/^rediss:\/\//i', 'tls://', $url);

        return (string) preg_replace('/^tls:\/\//i', 'tls://', $url);
    }

    /**
     * Mirror the stored hash. Never throws: the database write already happened.
     *
     * @return string|null the connection that stored it, or null when Redis is unavailable
     */
    public function store(User $user, string $purpose, string $hash, int $ttl): ?string
    {
        $connection = $this->connection();

        if ($connection === null) {
            return null;
        }

        try {
            Redis::connection($connection)->set($this->key($user, $purpose), $hash, 'EX', $ttl);
        } catch (\Throwable $throwable) {
            $this->logFailure($connection, $throwable);

            return null;
        }

        return $connection;
    }

    /**
     * Drop the mirror, e.g. after a successful verification or when a delivery
     * failed and the code was invalidated.
     */
    public function forget(User $user, string $purpose): void
    {
        $connection = $this->connection();

        if ($connection === null) {
            return;
        }

        try {
            Redis::connection($connection)->del($this->key($user, $purpose));
        } catch (\Throwable $throwable) {
            $this->logFailure($connection, $throwable);
        }
    }

    /**
     * Mirror read. Not used for the verification decision (see class comment), but
     * kept for operators and tests.
     */
    public function read(User $user, string $purpose): ?string
    {
        $connection = $this->connection();

        if ($connection === null) {
            return null;
        }

        try {
            $value = Redis::connection($connection)->get($this->key($user, $purpose));
        } catch (\Throwable $throwable) {
            $this->logFailure($connection, $throwable);

            return null;
        }

        return $value !== null && $value !== false ? (string) $value : null;
    }

    /**
     * Key layout from the agreed design: {app}:{env}:otp:{purpose}:{user_uuid}.
     * No phone number, no email, no code.
     */
    public function key(User $user, string $purpose): string
    {
        return sprintf(
            '%s:%s:otp:%s:%s',
            Str::slug((string) config('app.name'), '_'),
            (string) config('app.env'),
            $purpose,
            $user->id
        );
    }

    /**
     * First connection that answers a ping; memoized per request. Tries Upstash
     * first, then the local Redis, then gives up (DB only).
     */
    public function connection(): ?string
    {
        if ($this->resolved) {
            return $this->connectionName;
        }

        $this->resolved = true;
        $this->connectionName = null;

        foreach ($this->candidates() as $name) {
            try {
                Redis::connection($name)->ping();
                $this->connectionName = $name;

                break;
            } catch (\Throwable $throwable) {
                $this->logFailure($name, $throwable);
            }
        }

        return $this->connectionName;
    }

    /**
     * Configured connections in the agreed order. Also used by the settings cache
     * (App\Services\Settings\AppSettingCache), which shares the same Redis.
     */
    public static function candidates(): array
    {
        $candidates = [];

        if ((string) config('database.redis.otp_upstash.url') !== '') {
            $candidates[] = self::CONNECTION_UPSTASH;
        }

        // Host dan port yang menentukan; password boleh kosong (Redis tanpa
        // autentikasi memang ada, mis. di jaringan internal).
        $local = (array) config('database.redis.otp_local');
        if (!empty($local['host']) && !empty($local['port'])) {
            $candidates[] = self::CONNECTION_LOCAL;
        }

        return $candidates;
    }

    /**
     * Coarse category of a Redis failure. The message is only inspected here: it
     * can hold the scheme, host and port (Predis adds them), so callers log or
     * show the category instead.
     */
    public static function errorKind(\Throwable $throwable): string
    {
        $message = strtolower($throwable->getMessage());

        // "Error while reading line/bytes from the server" is how Predis reports
        // a read_write_timeout that expired.
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')
            || str_contains($message, 'error while reading')) {
            return self::ERROR_TIMEOUT;
        }
        if (str_contains($message, 'noauth') || str_contains($message, 'wrongpass')
            || str_contains($message, 'invalid password') || str_contains($message, 'authentication')
            || str_contains($message, 'invalid username-password')) {
            return self::ERROR_AUTH;
        }
        if (str_contains($message, 'refused')) {
            return self::ERROR_REFUSED;
        }

        return self::ERROR_OTHER;
    }

    /**
     * Failures are logged with the connection name and error category only: no
     * hash, code, credential, host or raw exception message (Admin can read the
     * activity log).
     */
    private function logFailure(string $connection, \Throwable $throwable): void
    {
        addToLog('OTP redis mirror gagal | connection: '.$connection.' | error: '.self::errorKind($throwable));
    }
}
