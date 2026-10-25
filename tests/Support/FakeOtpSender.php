<?php

namespace Tests\Support;

use App\Services\Otp\OtpSender;

/**
 * Delivery stub for tests: records what would be sent without any HTTP call.
 */
class FakeOtpSender extends OtpSender
{
    /** @var array<int, array<string, mixed>> */
    public $sent = [];

    public function sendCode($phoneNumber, string $purpose, string $otp, string $context, $userId = null): array
    {
        $this->sent[] = ['kind' => 'code', 'phone' => $phoneNumber, 'purpose' => $purpose, 'otp' => $otp];

        return ['success' => true, 'channel' => 'whatsapp', 'message' => 'Ok'];
    }

    public function sendNotice($phoneNumber, string $noticeKey, array $replace, string $context, $userId = null): array
    {
        $this->sent[] = ['kind' => 'notice', 'phone' => $phoneNumber, 'notice_key' => $noticeKey];

        return ['success' => true, 'channel' => 'whatsapp', 'message' => 'Ok'];
    }
}
