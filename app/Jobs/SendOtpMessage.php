<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Otp\EmailChannel;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;

/**
 * Queued OTP/notification delivery.
 *
 * Only used for sends whose result is not shown to the user inline: the reset
 * password OTP (its answer is generic anyway) and plain notifications (phone
 * number changed). Registration and change-number sends stay synchronous because
 * the user must be told right away when a code failed to arrive.
 *
 * With QUEUE_CONNECTION=sync (the current setting) this runs inside the request
 * and behaves exactly like the inline send it replaced.
 *
 * The payload may carry an OTP code, so it is stored encrypted: the `jobs` and
 * `failed_jobs` tables never contain a plaintext code.
 *
 * The resend cooldown is set at dispatch time, not when the job runs.
 */
class SendOtpMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int transient provider failures are worth retrying */
    public $tries = 3;

    /** @var array<int, int> */
    public $backoff = [10, 60];

    /** @var string Crypt::encryptString() of the delivery payload */
    private $encryptedPayload;

    private function __construct(array $payload)
    {
        $this->encryptedPayload = Crypt::encryptString((string) json_encode($payload));
    }

    /**
     * A code, delivered through the default OTP channel (WhatsApp/Telegram).
     */
    public static function withCode(string $phoneNumber, string $purpose, string $otp, string $context, $userId = null): self
    {
        return new self([
            'kind' => 'code',
            'transport' => 'channel',
            'phone' => $phoneNumber,
            'purpose' => $purpose,
            'otp' => $otp,
            'context' => $context,
            'user_id' => $userId,
        ]);
    }

    /**
     * A notification without a code through the default OTP channel.
     */
    public static function withNotice(string $phoneNumber, string $noticeKey, array $replace, string $context, $userId = null): self
    {
        return new self([
            'kind' => 'notice',
            'transport' => 'channel',
            'phone' => $phoneNumber,
            'notice_key' => $noticeKey,
            'replace' => $replace,
            'context' => $context,
            'user_id' => $userId,
        ]);
    }

    /**
     * A code by email (the "kirim via email" option). Availability is checked
     * again at run time.
     */
    public static function withEmailCode(string $purpose, string $otp, string $context, $userId = null): self
    {
        return new self([
            'kind' => 'code',
            'transport' => 'email',
            'purpose' => $purpose,
            'otp' => $otp,
            'context' => $context,
            'user_id' => $userId,
        ]);
    }

    /**
     * A notification without a code by email. The sender checks the
     * email availability again at run time.
     */
    public static function withEmailNotice(string $noticeKey, array $replace, string $context, $userId = null): self
    {
        return new self([
            'kind' => 'notice',
            'transport' => 'email',
            'notice_key' => $noticeKey,
            'replace' => $replace,
            'context' => $context,
            'user_id' => $userId,
        ]);
    }

    public function handle(OtpSender $sender, OtpService $otpService, EmailChannel $email): void
    {
        $payload = json_decode(Crypt::decryptString($this->encryptedPayload), true);

        if (!is_array($payload) || empty($payload['context'])) {
            return;
        }

        $user = empty($payload['user_id']) ? null : User::find($payload['user_id']);

        if (($payload['transport'] ?? '') === 'email') {
            if (!$user) {
                return;
            }

            if (($payload['kind'] ?? '') === 'code') {
                $result = $email->sendCode($user, (string) $payload['purpose'], (string) $payload['otp'], (string) $payload['context']);

                if (!$result['success']) {
                    $otpService->invalidateIssuedCode($user, (string) $payload['purpose'], (string) $payload['otp']);
                }

                return;
            }

            $email->sendNotice($user, (string) $payload['notice_key'], (array) ($payload['replace'] ?? []), (string) $payload['context']);

            return;
        }

        if (($payload['kind'] ?? '') === 'notice') {
            $sender->sendNotice(
                (string) $payload['phone'],
                (string) $payload['notice_key'],
                (array) ($payload['replace'] ?? []),
                (string) $payload['context'],
                $payload['user_id'] ?? null
            );

            return;
        }

        $result = $sender->sendCode(
            (string) $payload['phone'],
            (string) $payload['purpose'],
            (string) $payload['otp'],
            (string) $payload['context'],
            $payload['user_id'] ?? null
        );

        // A code that never arrived is dropped - but only when it is still the
        // stored one: a job that fails late must not destroy a newer code.
        if (!$result['success'] && $user) {
            $otpService->invalidateIssuedCode($user, (string) $payload['purpose'], (string) $payload['otp']);
        }
    }
}
