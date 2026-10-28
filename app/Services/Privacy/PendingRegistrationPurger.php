<?php

namespace App\Services\Privacy;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Registrasi yang berhenti di status "Pengajuan" dihapus setelah melewati masa
 * retensi (config privacy.pending_registration_retention_days), tanpa cron:
 *
 * - scheduleDailyPurge() dipanggil dari halaman login/registrasi dan menjalankan
 *   pembersihan paling banyak sekali sehari, setelah response terkirim. Pembersihan
 *   yang sama juga menganonimkan log kunjungan lama (VisitLogAnonymizer);
 * - isExpired()/purgeExpiredMatching() dipakai saat registrasi diakses lagi,
 *   sehingga hasilnya tidak bergantung pada kapan pembersihan terakhir berjalan.
 */
class PendingRegistrationPurger
{
    public const CACHE_KEY = 'privacy:purge-pending-registrations';

    // Registrations erased per trigger, so one request never carries a large
    // backlog (e.g. the first run after deploy); the rest follows on the next triggers.
    public const BATCH_SIZE = 50;

    public function __construct(private UserDataEraser $eraser, private VisitLogAnonymizer $visitLogs)
    {
    }

    public static function retentionDays(): int
    {
        return max(1, (int) config('privacy.pending_registration_retention_days', 30));
    }

    public function isExpired(User $user): bool
    {
        return $user->status === 'Pengajuan'
            && !empty($user->created_at)
            && $user->created_at->lt(now()->subDays(static::retentionDays()));
    }

    public function scheduleDailyPurge(): void
    {
        // Atomic on the file and redis cache stores: concurrent requests start at most one purge.
        if (!Cache::add(self::CACHE_KEY, 1, now()->addDay())) {
            return;
        }

        // Terminating callbacks stay registered on a long-lived application
        // instance (tests, workers): run this one only once.
        $done = false;
        app()->terminating(function () use (&$done) {
            if ($done) {
                return;
            }
            $done = true;

            try {
                $this->purgeExpired();
                $this->visitLogs->anonymizeExpired();

                if ($this->expiredQuery()->exists() || $this->visitLogs->hasBacklog()) {
                    // Backlog left: let the next visitor continue instead of waiting a day.
                    Cache::forget(self::CACHE_KEY);
                }
            } catch (\Throwable $e) {
                // Let the next visitor try again instead of waiting a whole day.
                Cache::forget(self::CACHE_KEY);
                report($e);
            }
        });
    }

    /**
     * Menghapus paling banyak BATCH_SIZE registrasi kedaluwarsa (yang tertua dulu).
     *
     * @return int jumlah registrasi yang dihapus
     */
    public function purgeExpired(): int
    {
        $users = $this->expiredQuery()->orderBy('created_at')->limit(self::BATCH_SIZE)->get();

        foreach ($users as $user) {
            $this->eraser->erase($user);
        }

        return $users->count();
    }

    /**
     * Menghapus registrasi kedaluwarsa yang memakai salah satu nilai ini, agar
     * orang yang sama bisa mendaftar ulang (aturan unique) walau pembersihan
     * harian belum berjalan. Input mentah: hanya string tidak kosong yang dipakai.
     *
     * @param  array<string, mixed>  $values  kolom => nilai (email, phone_number, nik)
     */
    public function purgeExpiredMatching(array $values): void
    {
        $values = array_filter(
            array_intersect_key($values, array_flip(['email', 'phone_number', 'nik'])),
            fn ($value) => is_string($value) && $value !== ''
        );

        if ($values === []) {
            return;
        }

        $this->expiredQuery()
            ->where(function ($query) use ($values) {
                foreach ($values as $column => $value) {
                    $query->orWhere($column, $value);
                }
            })
            ->get()
            ->each(fn (User $user) => $this->eraser->erase($user));
    }

    private function expiredQuery()
    {
        return User::where('status', 'Pengajuan')
            ->where('created_at', '<', now()->subDays(static::retentionDays()));
    }
}
