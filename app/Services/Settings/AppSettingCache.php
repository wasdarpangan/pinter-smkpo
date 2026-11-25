<?php

namespace App\Services\Settings;

use App\Services\Otp\OtpRedisStore;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Best-effort Redis cache for application settings read from the database, so the
 * apps table is not queried on every OTP send.
 *
 * - Same Redis as the OTP mirror (Upstash first, then local), no extra env.
 * - The whole payload is encrypted with APP_KEY; Redis never holds a plain secret.
 * - TTL 60 minutes by default; saving the settings deletes the keys on every
 *   configured Redis. A caller whose figures go stale faster may ask for a
 *   shorter TTL per entry (see LandingStatistics), but the settings themselves
 *   keep the long one: they change rarely and every miss costs a database read.
 * - Any Redis or decrypt failure is a cache miss: the caller reads the database.
 */
class AppSettingCache
{
    public const TTL = 3600;

    /** @var string|null */
    private $connectionName;

    /** @var bool */
    private $resolved = false;

    public function get(string $name): ?array
    {
        $connection = $this->connection();
        if ($connection === null) {
            return null;
        }

        try {
            $payload = Redis::connection($connection)->get($this->key($name));
        } catch (\Throwable $throwable) {
            $this->logFailure('get', $connection, $throwable);

            return null;
        }

        if ($payload === null || $payload === false || $payload === '') {
            return null;
        }

        try {
            $value = json_decode(Crypt::decryptString((string) $payload), true);
        } catch (DecryptException $exception) {
            // E.g. APP_KEY changed: drop the unreadable entry and read the database.
            $this->delete($connection, $name);

            return null;
        }

        return is_array($value) ? $value : null;
    }

    /**
     * @param  int|null  $ttl  seconds to keep the entry; null uses self::TTL.
     *                         A value below 1 is ignored, so a miscalculated TTL
     *                         cannot turn the cache off or make Redis reject SET.
     * @return bool true only when Redis actually stored the entry; false when no
     *              Redis answers or the write was refused (e.g. out of memory)
     */
    public function put(string $name, array $value, ?int $ttl = null): bool
    {
        $connection = $this->connection();
        if ($connection === null) {
            return false;
        }

        $seconds = ($ttl !== null && $ttl > 0) ? $ttl : self::TTL;

        try {
            Redis::connection($connection)->set($this->key($name), Crypt::encryptString(json_encode($value)), 'EX', $seconds);

            return true;
        } catch (\Throwable $throwable) {
            $this->logFailure('set', $connection, $throwable);

            return false;
        }
    }

    /**
     * Delete the given entries on every configured Redis, not only the one answering
     * now: an entry written while Upstash was down lives on the local Redis.
     *
     * @return bool false when at least one Redis could not be cleared
     */
    public function forget(array $names): bool
    {
        $cleared = true;

        foreach (OtpRedisStore::candidates() as $connection) {
            foreach ($names as $name) {
                $cleared = $this->delete($connection, $name) && $cleared;
            }
        }

        return $cleared;
    }

    /** {app}:{env}:settings:{name}:v1 - no secret in the key. */
    public function key(string $name): string
    {
        return sprintf(
            '%s:%s:settings:%s:v1',
            Str::slug((string) config('app.name'), '_'),
            (string) config('app.env'),
            $name
        );
    }

    private function delete(string $connection, string $name): bool
    {
        try {
            Redis::connection($connection)->del($this->key($name));

            return true;
        } catch (\Throwable $throwable) {
            $this->logFailure('del', $connection, $throwable);

            return false;
        }
    }

    /** First connection that answers a ping; memoized for this request. */
    private function connection(): ?string
    {
        if ($this->resolved) {
            return $this->connectionName;
        }

        $this->resolved = true;

        foreach (OtpRedisStore::candidates() as $name) {
            try {
                Redis::connection($name)->ping();

                return $this->connectionName = $name;
            } catch (\Throwable $throwable) {
                $this->logFailure('ping', $name, $throwable);
            }
        }

        return null;
    }

    private function logFailure(string $command, string $connection, \Throwable $throwable): void
    {
        Log::warning('Redis cache pengaturan gagal.', [
            'command' => $command,
            'connection' => $connection,
            'info' => substr($throwable->getMessage(), 0, 80),
        ]);
    }
}
