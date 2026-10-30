<?php

namespace App\Services\Otp;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * The single place that issues and verifies OTP codes.
 *
 * Only `hash_hmac('sha256', purpose|user_id|code)` is stored, so a database row,
 * backup or query log cannot be replayed to pass verification. The purpose and
 * the user id are part of the hash: a code issued for one purpose (or one user)
 * never verifies for another.
 */
class OtpService
{
    public const PURPOSE_REGISTER_PHONE = 'register_phone';
    public const PURPOSE_RESET_PASSWORD = 'reset_password';
    public const PURPOSE_CHANGE_PHONE = 'change_phone';
    public const PURPOSE_VERIFY_EMAIL = 'verify_email';

    public const RESULT_OK = 'ok';
    public const RESULT_INVALID = 'invalid';
    public const RESULT_EXPIRED = 'expired';
    public const RESULT_LOCKED = 'locked';
    public const RESULT_MISSING = 'missing';

    /** @var OtpRedisStore best-effort mirror of the hash (dual write) */
    private $redis;

    public function __construct(OtpRedisStore $redis)
    {
        $this->redis = $redis;
    }

    /**
     * Issue a new code for the user and purpose, replacing any previous one.
     * Returns the plain code so the caller can hand it to the delivery channel;
     * it is never persisted and never logged.
     */
    public function issue(User $user, string $purpose): string
    {
        $otp = (string) random_int(100000, 999999);

        $user->otp_hash = $this->hash($user, $purpose, $otp);
        $user->otp_purpose = $purpose;
        // Whole seconds: the column has no fractional part, and PostgreSQL rounds
        // (rather than truncates) fractions, which could push the stored expiry
        // past the TTL by up to a second.
        $user->otp_expires_at = now()->addSeconds((int) config('otp.ttl'))->startOfSecond();
        $user->otp_attempts = 0;
        // Legacy plaintext column: no longer written to, kept only for old rows.
        $user->otp = null;
        $user->save();

        // DB is the source of truth; Redis only mirrors the same hash.
        $this->redis->store($user, $purpose, $user->otp_hash, (int) config('otp.ttl'));

        return $otp;
    }

    /**
     * Check the submitted code. A successful code is consumed (single use); a
     * wrong code costs one attempt and destroys the code at the limit.
     *
     * Confirmation always starts from Redis (its native TTL included) and falls
     * back to the database when the key is missing, the connection is down, or the
     * mirror no longer matches the database row (a stale mirror must never decide
     * over a code the database still holds).
     *
     * @return string one of RESULT_OK, RESULT_INVALID, RESULT_EXPIRED,
     *                RESULT_LOCKED, RESULT_MISSING
     */
    public function verify(User $user, string $purpose, $input): string
    {
        $input = is_scalar($input) ? (string) $input : '';
        $computed = $this->hash($user, $purpose, $input);

        $storedHash = $this->redis->read($user, $purpose);

        if ($storedHash !== null) {
            // A consumed or superseded code must not come back to life through a
            // mirror that failed to be deleted/updated.
            if ($user->otp_purpose !== $purpose || (string) $user->otp_hash !== (string) $storedHash) {
                $this->redis->forget($user, $purpose);
                $storedHash = null;
            }
        }

        if ($storedHash !== null) {
            if (!hash_equals($storedHash, $computed)) {
                return $this->countFailedAttempt($user, $purpose);
            }

            return $this->consume($user, $purpose, $computed);
        }

        // Fallback: database (Redis tidak terhubung / key tidak ada / mirror tidak sinkron).
        if (empty($user->otp_hash) || $user->otp_purpose !== $purpose) {
            return self::RESULT_MISSING;
        }

        if ($this->isExpired($user)) {
            $this->invalidateIfCurrent($user, $purpose, (string) $user->otp_hash);
            return self::RESULT_EXPIRED;
        }

        if (!hash_equals($user->otp_hash, $computed)) {
            return $this->countFailedAttempt($user, $purpose);
        }

        return $this->consume($user, $purpose, $computed);
    }

    /**
     * Drop a specific code, but only while it is still the stored one: a
     * job that fails late must not destroy a newer code the user just requested.
     */
    public function invalidateIssuedCode(User $user, string $purpose, $otp): bool
    {
        $input = is_scalar($otp) ? (string) $otp : '';

        if (empty($user->otp_hash) || $user->otp_purpose !== $purpose) {
            return false;
        }

        $hash = $this->hash($user, $purpose, $input);

        if (!hash_equals($user->otp_hash, $hash)) {
            return false;
        }

        // Conditional on the database row, not on this (possibly stale) model.
        return $this->invalidateIfCurrent($user, $purpose, $hash);
    }

    /**
     * Remember that a code was just delivered, so the same user+purpose cannot
     * request another one immediately (server-side cooldown).
     */
    public function markResendCooldown(User $user, string $purpose): void
    {
        $seconds = (int) config('otp.resend_cooldown');

        Cache::put($this->cooldownKey($user, $purpose), now()->addSeconds($seconds)->getTimestamp(), $seconds);
    }

    /**
     * Seconds the user still has to wait before a new code may be issued.
     */
    public function resendWaitingSeconds(User $user, string $purpose): int
    {
        $availableAt = (int) Cache::get($this->cooldownKey($user, $purpose), 0);

        return max(0, $availableAt - now()->getTimestamp());
    }

    /**
     * Drop any pending code for the user, e.g. after a successful verification or
     * when the delivery channel failed.
     */
    public function invalidate(User $user): void
    {
        $purpose = $user->otp_purpose;

        $user->otp_hash = null;
        $user->otp_purpose = null;
        $user->otp_expires_at = null;
        $user->otp_attempts = 0;
        $user->save();

        if (!empty($purpose)) {
            $this->redis->forget($user, $purpose);
        }
    }

    /**
     * User-facing reason for a failed verification. Deliberately does not reveal
     * the stored code or how close a guess was.
     */
    public static function failureMessage(string $result): string
    {
        switch ($result) {
            case self::RESULT_EXPIRED:
                return 'Kode OTP sudah kedaluwarsa, silakan kirim ulang kode baru.';
            case self::RESULT_LOCKED:
                return 'Kode OTP salah terlalu banyak kali, silakan kirim ulang kode baru.';
            case self::RESULT_MISSING:
                return 'Kode OTP tidak ditemukan, silakan kirim ulang kode baru.';
            default:
                return 'Kode OTP tidak sesuai!';
        }
    }

    /**
     * Single use, enforced by the database: the code is consumed only when
     * one conditional UPDATE clears exactly this hash while it is still current,
     * unexpired and under the attempt limit. Concurrent submissions of the same
     * code, a stale Redis mirror or a stale model can therefore never succeed twice.
     */
    private function consume(User $user, string $purpose, string $hash): string
    {
        $consumed = User::whereKey($user->getKey())
            ->where('otp_hash', $hash)
            ->where('otp_purpose', $purpose)
            ->where('otp_expires_at', '>', now())
            ->where('otp_attempts', '<', (int) config('otp.max_attempts'))
            ->update($this->clearedState());

        if ($consumed === 1) {
            $this->syncOtpState($user, $this->clearedState());
            $this->redis->forget($user, $purpose);

            return self::RESULT_OK;
        }

        // Nothing was consumed: report why, from the row as it is now.
        $current = User::whereKey($user->getKey())->first();

        if (!$current || (string) $current->otp_hash !== $hash || $current->otp_purpose !== $purpose) {
            $this->syncOtpState($user, $current ? $this->otpStateOf($current) : $this->clearedState());

            return self::RESULT_MISSING;
        }

        $this->invalidateIfCurrent($user, $purpose, $hash);

        return $this->isExpired($current) ? self::RESULT_EXPIRED : self::RESULT_LOCKED;
    }

    /**
     * A wrong code costs exactly one attempt, counted by an atomic increment on the
     * code it was checked against, so parallel guesses cannot overwrite each
     * other's count and a guess against an old code never touches a newer one.
     */
    private function countFailedAttempt(User $user, string $purpose): string
    {
        $hash = (string) $user->otp_hash;

        $counted = User::whereKey($user->getKey())
            ->where('otp_hash', $hash)
            ->where('otp_purpose', $purpose)
            ->increment('otp_attempts');

        $current = User::whereKey($user->getKey())->first();

        if ($current) {
            $this->syncOtpState($user, $this->otpStateOf($current));
        }

        if ($counted !== 1) {
            // The code changed or was consumed meanwhile; this guess was still wrong.
            return self::RESULT_INVALID;
        }

        if ((int) $user->otp_attempts >= (int) config('otp.max_attempts')) {
            $this->invalidateIfCurrent($user, $purpose, $hash);
            return self::RESULT_LOCKED;
        }

        return self::RESULT_INVALID;
    }

    /**
     * Drop the code only while the database still holds this exact hash, so a
     * newer code issued in the meantime survives.
     */
    private function invalidateIfCurrent(User $user, string $purpose, string $hash): bool
    {
        $cleared = User::whereKey($user->getKey())
            ->where('otp_hash', $hash)
            ->where('otp_purpose', $purpose)
            ->update($this->clearedState());

        if ($cleared !== 1) {
            return false;
        }

        $this->syncOtpState($user, $this->clearedState());
        $this->redis->forget($user, $purpose);

        return true;
    }

    private function clearedState(): array
    {
        return [
            'otp_hash' => null,
            'otp_purpose' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
        ];
    }

    private function otpStateOf(User $user): array
    {
        return [
            'otp_hash' => $user->otp_hash,
            'otp_purpose' => $user->otp_purpose,
            'otp_expires_at' => $user->otp_expires_at,
            'otp_attempts' => (int) $user->otp_attempts,
        ];
    }

    /**
     * Mirror what the database now holds onto the caller's model without marking
     * it dirty, so a later save() by the controller cannot write stale OTP values.
     */
    private function syncOtpState(User $user, array $state): void
    {
        $user->forceFill($state);
        $user->syncOriginalAttributes(array_keys($state));
    }

    private function isExpired(User $user): bool
    {
        return empty($user->otp_expires_at) || now()->greaterThan($user->otp_expires_at);
    }

    private function hash(User $user, string $purpose, string $otp): string
    {
        $key = (string) config('otp.hmac_key');

        if ($key === '') {
            // Fail closed: hashing with an empty key would let anyone who
            // reads the table brute-force active codes offline.
            throw new \RuntimeException('Kunci HMAC OTP belum dikonfigurasi (OTP_HMAC_KEY atau APP_KEY).');
        }

        return hash_hmac('sha256', $purpose.'|'.$user->id.'|'.$otp, $key);
    }

    private function cooldownKey(User $user, string $purpose): string
    {
        return 'otp:resend:'.$purpose.':'.$user->id;
    }
}
