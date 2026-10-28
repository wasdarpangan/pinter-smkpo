<?php

namespace App\Services\Privacy;

use App\Models\User;
use App\Models\UserConsent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan Syarat & Ketentuan dan Kebijakan Privasi (UU No. 27 Tahun 2022).
 * Versi yang berlaku ada di config/privacy.php.
 */
class TermsConsent
{
    public static function currentVersion(): string
    {
        return (string) config('privacy.terms.version');
    }

    public static function effectiveDate(): string
    {
        return (string) config('privacy.terms.effective_date');
    }

    /**
     * Akun yang belum pernah menyetujui (user lama) atau menyetujui versi lain
     * wajib menyetujui versi yang berlaku sebelum memakai aplikasi.
     */
    public static function needsConsent(User $user): bool
    {
        return (string) $user->terms_version !== static::currentVersion();
    }

    /**
     * Mencatat persetujuan versi yang berlaku untuk pemilik akun. Jangan
     * dipanggil saat admin sedang "login sebagai" user.
     */
    public static function record(User $user, Request $request): void
    {
        $now = now();
        $version = static::currentVersion();

        DB::transaction(function () use ($user, $request, $now, $version) {
            $user->terms_version = $version;
            $user->terms_accepted_at = $now;
            $user->save();

            UserConsent::create([
                'user_id' => $user->id,
                'terms_version' => $version,
                'accepted_at' => $now,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            ]);
        });
    }
}
