<?php

namespace App\Services\Privacy;

use App\Models\Visitor;

/**
 * Log kunjungan (visits) tidak terhubung ke akun, tetapi IP dan user agent tetap
 * data pribadi. Setelah masa retensi (config privacy.visit_log_retention_days)
 * kedua kolom itu dikosongkan; baris dan waktunya tetap ada sehingga statistik
 * kunjungan di dashboard (hanya menghitung baris) tidak berubah. Dijalankan oleh
 * pembersihan harian PendingRegistrationPurger, tanpa cron.
 */
class VisitLogAnonymizer
{
    // Rows anonymised per trigger; the rest follows on the next triggers.
    public const BATCH_SIZE = 1000;

    public static function retentionDays(): int
    {
        return max(1, (int) config('privacy.visit_log_retention_days', 30));
    }

    /**
     * @return int jumlah baris yang dianonimkan
     */
    public function anonymizeExpired(): int
    {
        $ids = $this->expiredQuery()->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return Visitor::whereIn('id', $ids->all())->update(['ip' => null, 'useragent' => null]);
    }

    public function hasBacklog(): bool
    {
        return $this->expiredQuery()->exists();
    }

    private function expiredQuery()
    {
        return Visitor::where('created_at', '<', now()->subDays(static::retentionDays()))
            ->where(function ($query) {
                $query->whereNotNull('ip')->orWhereNotNull('useragent');
            });
    }
}
