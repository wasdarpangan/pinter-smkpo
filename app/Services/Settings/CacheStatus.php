<?php

namespace App\Services\Settings;

use App\Services\Otp\OtpRedisStore;
use Illuminate\Support\Facades\Redis;

/**
 * Data for Pengaturan -> Status Cache (Super Admin only).
 *
 * - summary() reads configuration only (no network I/O), for the page itself.
 * - check() pings the Redis candidates in the same order as
 *   OtpRedisStore::connection(): the first one that answers is the active one and
 *   every candidate after it is skipped.
 *
 * Output is limited to labels, enums, latency and a timestamp: never a host, URL,
 * password or raw exception message, because REDIS_HOST_FROM_URL carries the
 * Upstash password.
 */
class CacheStatus
{
    public const STATUS_OK = 'ok';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    public const ERROR_TIMEOUT = OtpRedisStore::ERROR_TIMEOUT;
    public const ERROR_AUTH = OtpRedisStore::ERROR_AUTH;
    public const ERROR_REFUSED = OtpRedisStore::ERROR_REFUSED;
    public const ERROR_OTHER = OtpRedisStore::ERROR_OTHER;

    public const ACTIVE_UPSTASH = 'upstash';
    public const ACTIVE_LOCAL = 'local';
    public const ACTIVE_NONE = 'none';

    /** Candidate connections in the agreed order, with their public name and label. */
    private const CANDIDATES = [
        OtpRedisStore::CONNECTION_UPSTASH => ['name' => self::ACTIVE_UPSTASH, 'label' => 'Upstash'],
        OtpRedisStore::CONNECTION_LOCAL => ['name' => self::ACTIVE_LOCAL, 'label' => 'Redis lokal'],
    ];

    /**
     * Configuration only, no ping.
     */
    public function summary(): array
    {
        $configured = OtpRedisStore::candidates();
        $candidates = [];
        foreach (self::CANDIDATES as $connection => $meta) {
            $candidates[] = [
                'name' => $meta['name'],
                'label' => $meta['label'],
                'configured' => in_array($connection, $configured, true),
            ];
        }

        return [
            'cache_default' => (string) config('cache.default'),
            'landing_fallback_store' => (string) config('cache.landing_fallback_store', 'file'),
            'candidates' => $candidates,
        ];
    }

    /**
     * Ping the configured candidates in order and report the result.
     */
    public function check(): array
    {
        $configured = OtpRedisStore::candidates();
        $active = self::ACTIVE_NONE;
        $candidates = [];

        foreach (self::CANDIDATES as $connection => $meta) {
            $result = [
                'name' => $meta['name'],
                'label' => $meta['label'],
                'configured' => in_array($connection, $configured, true),
                'status' => self::STATUS_SKIPPED,
                'latency_ms' => null,
                'error_kind' => null,
            ];

            if ($result['configured'] && $active === self::ACTIVE_NONE) {
                $started = hrtime(true);
                try {
                    Redis::connection($connection)->ping();
                    $result['status'] = self::STATUS_OK;
                    $result['latency_ms'] = (int) round((hrtime(true) - $started) / 1e6);
                    $active = $meta['name'];
                } catch (\Throwable $throwable) {
                    $result['status'] = self::STATUS_FAILED;
                    $result['error_kind'] = self::errorKind($throwable);
                    $this->logFailure($connection, $result['error_kind']);
                }
            }

            $candidates[] = $result;
        }

        return [
            'cache_default' => (string) config('cache.default'),
            'redis_active' => $active,
            'candidates' => $candidates,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Coarse category of a connection failure (shared with the OTP mirror log).
     */
    public static function errorKind(\Throwable $throwable): string
    {
        return OtpRedisStore::errorKind($throwable);
    }

    /**
     * Same Log Aktivitas entry style as OtpRedisStore::logFailure(), but with the
     * error category only: the exception message can hold the host or URL.
     */
    private function logFailure(string $connection, string $kind): void
    {
        addToLog('Cek koneksi cache gagal | connection: '.$connection.' | error: '.$kind);
    }
}
