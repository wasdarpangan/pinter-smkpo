<?php

namespace App\Services\Settings;

use App\Jobs\SendCredentialChangeNotice;
use App\Models\User;
use App\Support\UserRolePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Safeguards around the SMTP/WatZap/SIASN credentials in Pengaturan (they win over
 * the environment, so changing them redirects OTP/email delivery or the SIASN login):
 *
 * - the Super Admin re-enters their password before every change or clear,
 *   with failed attempts rate limited per account;
 * - every change/clear is written to Log Aktivitas with the field names only;
 * - every change/clear is announced by email to all active, verified Super Admins.
 */
class CredentialChangeGuard
{
    public const PASSWORD_FIELD = 'current_password';

    private const DECAY_SECONDS = 900;

    /**
     * Check the password of the logged-in account.
     *
     * @param string $set SendCredentialChangeNotice::SET_SMTP, SET_WATZAP or SET_SIASN
     * @return string|null error message, or null when confirmed
     */
    public function confirmPassword(Request $request, string $set): ?string
    {
        $user = $this->actor();
        if ($user === null) {
            return 'Sesi tidak valid. Silakan login ulang.';
        }

        $key = 'credential-confirm:'.$user->id;
        $maxAttempts = max(1, (int) config('rate_limit.credential_confirm_per_15_minutes', 5));
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            addToLog('Konfirmasi password untuk kredensial '.$set.' ditolak: terlalu banyak percobaan');

            return 'Terlalu banyak percobaan konfirmasi password. Silakan coba lagi dalam '.$minutes.' menit. Tidak ada perubahan yang disimpan.';
        }

        $password = $request->input(self::PASSWORD_FIELD);
        if (!is_string($password) || $password === '') {
            return 'Masukkan password akun Anda untuk mengonfirmasi perubahan kredensial '.$set.'. Tidak ada perubahan yang disimpan.';
        }

        if (!Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            addToLog('Konfirmasi password gagal saat mengubah kredensial '.$set);

            return 'Password salah. Tidak ada perubahan kredensial '.$set.' yang disimpan.';
        }

        RateLimiter::clear($key);

        return null;
    }

    /**
     * Log Aktivitas entry and email notice for a saved change.
     *
     * @param string $action "mengubah" or "menghapus"
     * @param string[] $fields field labels (never values)
     * @param array|null $previousSmtp SMTP config in use before an SMTP change
     * @return bool false when the notice could not be queued (the change stays saved)
     */
    public function record(string $set, string $action, array $fields, ?array $previousSmtp = null): bool
    {
        $actor = $this->actor();
        $actorName = $actor ? (string) $actor->name : '-';

        addToLog($action === 'menghapus'
            ? 'Super Admin '.$actorName.' menghapus isian kredensial '.$set.' di Pengaturan (kembali ke environment): '.implode(', ', $fields)
            : 'Super Admin '.$actorName.' mengubah kredensial '.$set.': '.implode(', ', $fields));

        try {
            $pending = dispatch(new SendCredentialChangeNotice(
                $set,
                $action,
                $fields,
                $actorName,
                now()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB',
                $this->recipientIds(),
                $previousSmtp
            ));
            // With the sync queue the job would run inside this request: send it
            // after the response instead, so a slow SMTP never holds the page.
            if ((string) config('queue.default') === 'sync') {
                $pending->afterResponse();
            }
            // PendingDispatch dispatches on destruct: do it here, inside the try.
            unset($pending);
        } catch (\Throwable $throwable) {
            Log::warning('Notifikasi perubahan kredensial gagal dimasukkan ke queue.', ['set' => $set, 'info' => substr($throwable->getMessage(), 0, 80)]);

            return false;
        }

        return true;
    }

    /** Active Super Admins with a verified email address (the actor included). */
    public function recipientIds(): array
    {
        return User::where('role', UserRolePolicy::SUPER_ADMIN)
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereNotNull('email_verified_at')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('id')
            ->map(function ($id) {
                return (string) $id;
            })
            ->all();
    }

    private function actor(): ?User
    {
        $id = session('id');

        return $id ? User::find($id) : null;
    }
}
