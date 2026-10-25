<?php

namespace App\Services\Otp;

use App\Models\User;

/**
 * Email verification with an OTP code.
 *
 * Used by the second registration step (WA -> Email -> Aktif) and by the
 * non-blocking reminder for accounts whose email is not verified yet. Sending is
 * synchronous: the user sees whether the code went out.
 */
class EmailVerification
{
    /** @var OtpService */
    private $otp;

    /** @var EmailChannel */
    private $email;

    public function __construct(OtpService $otp, EmailChannel $email)
    {
        $this->otp = $otp;
        $this->email = $email;
    }

    /**
     * True when the step is relevant: the email channel works and the address is
     * still unverified.
     */
    public function isUsable(User $user): bool
    {
        return empty($user->email_verified_at)
            && (string) $user->email !== ''
            && $this->email->isAvailable();
    }

    /**
     * Issue and send a code to the user's email address.
     *
     * @return array{success: bool, channel: string, message: string}
     */
    public function send(User $user, string $context): array
    {
        $code = $this->otp->issue($user, OtpService::PURPOSE_VERIFY_EMAIL);

        $result = $this->email->sendCode($user, OtpService::PURPOSE_VERIFY_EMAIL, $code, $context);

        if ($result['success']) {
            $this->otp->markResendCooldown($user, OtpService::PURPOSE_VERIFY_EMAIL);
        } else {
            $this->otp->invalidateIssuedCode($user, OtpService::PURPOSE_VERIFY_EMAIL, $code);
        }

        return $result;
    }

    /**
     * Verify the code and, when correct, mark the email address as verified.
     *
     * @return string OtpService::RESULT_*
     */
    public function confirm(User $user, $input): string
    {
        $result = $this->otp->verify($user, OtpService::PURPOSE_VERIFY_EMAIL, $input);

        if ($result === OtpService::RESULT_OK) {
            $user->email_verified_at = date('Y-m-d H:i:s');
            $user->save();

            addToLog('Email terverifikasi', $user->id);
        }

        return $result;
    }

    /**
     * Seconds until another code may be requested (server-side cooldown).
     */
    public function waitingSeconds(User $user): int
    {
        return $this->otp->resendWaitingSeconds($user, OtpService::PURPOSE_VERIFY_EMAIL);
    }
}
