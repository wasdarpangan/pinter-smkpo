<?php

namespace App\Services\Security;

use App\Models\Apps;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Masa berlaku password (Pengaturan -> Keamanan Akun).
 *
 * A password must be changed when the account is flagged must_change_password
 * (set or reset by an admin) or when password_changed_at + N months has passed,
 * N being apps.password_expiry_months (0 = never expires). Months are added
 * without overflow: 31 January + 1 month = 28/29 February.
 *
 * The setting is read at most once per request.
 */
class PasswordExpiry
{
    public const MAX_MONTHS = 24;
    public const REMINDER_DAYS = 7;

    public const REASON_ADMIN = 'admin';
    public const REASON_EXPIRED = 'expired';

    /** Request attribute holding the setting read for the current request. */
    private const REQUEST_KEY = 'password_expiry_months';

    public function months(): int
    {
        // Kept on the request rather than on this object, so a long-lived container
        // (tests, queue workers) never serves a value read for an earlier request.
        $attributes = request()->attributes;
        if ($attributes->has(self::REQUEST_KEY)) {
            return (int) $attributes->get(self::REQUEST_KEY);
        }

        $months = 0;
        try {
            $value = Apps::query()->value('password_expiry_months');
            $months = is_numeric($value) ? max(0, min(self::MAX_MONTHS, (int) $value)) : 0;
        } catch (\Throwable $throwable) {
            // Settings not reachable (e.g. before the migration ran): expiry stays off.
            $months = 0;
        }

        $attributes->set(self::REQUEST_KEY, $months);

        return $months;
    }

    /** Forget the value read for this request after the setting is saved. */
    public function refresh(): void
    {
        request()->attributes->remove(self::REQUEST_KEY);
    }

    /** Moment the current password expires; null when expiry is off. */
    public function expiresAt(User $user): ?CarbonInterface
    {
        $months = $this->months();
        if ($months <= 0) {
            return null;
        }

        // An account without a recorded change (rows written outside Eloquent) is
        // treated as changed now, so it is never locked out by surprise.
        $changedAt = $user->password_changed_at ? Carbon::parse($user->password_changed_at) : Carbon::now();

        return $changedAt->copy()->addMonthsNoOverflow($months);
    }

    public function isExpired(User $user): bool
    {
        $expiresAt = $this->expiresAt($user);

        return $expiresAt !== null && $expiresAt->lessThanOrEqualTo(Carbon::now());
    }

    /** Why the user must change the password now, or null when not required. */
    public function reason(User $user): ?string
    {
        if ($user->must_change_password) {
            return self::REASON_ADMIN;
        }

        return $this->isExpired($user) ? self::REASON_EXPIRED : null;
    }

    /** Whole days left before expiry when inside the reminder window, otherwise null. */
    public function reminderDaysLeft(User $user): ?int
    {
        if ($this->reason($user) !== null) {
            return null;
        }

        $expiresAt = $this->expiresAt($user);
        if ($expiresAt === null) {
            return null;
        }

        $now = Carbon::now();
        if ($expiresAt->greaterThan($now->copy()->addDays(self::REMINDER_DAYS))) {
            return null;
        }

        return max(0, (int) $now->copy()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay()));
    }

    /** Record a password the user chose (self change or OTP reset). */
    public static function markChangedByUser(User $user): void
    {
        $user->password_changed_at = Carbon::now();
        $user->must_change_password = false;
    }

    /** Record a password an admin set for the user: it must be changed at next login. */
    public static function markSetByAdmin(User $user): void
    {
        $user->password_changed_at = Carbon::now();
        $user->must_change_password = true;
    }
}
