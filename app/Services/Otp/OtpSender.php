<?php

namespace App\Services\Otp;

/**
 * Delivers OTP messages through the configured channel and reports what really
 * happened, so a caller never tells the user "code sent" when the provider
 * refused it.
 *
 * One masked audit line is written per attempt; the code itself is never logged.
 */
class OtpSender
{
    public const CHANNEL_NONE = 'none';

    /**
     * Send a code for the given situation. The text is formatted for the channel
     * that will actually deliver it.
     *
     * @param string $purpose wording of the code (register_phone, reset_password,
     *                        change_phone, verify_email)
     * @return array{success: bool, channel: string, message: string}
     */
    public function sendCode($phoneNumber, string $purpose, string $otp, string $context, $userId = null): array
    {
        $channel = getOtpChannel();

        if ($channel === null) {
            return $this->failed($context, self::CHANNEL_NONE, $phoneNumber, 'Channel pengiriman OTP belum dikonfigurasi', $userId);
        }

        return $this->send($phoneNumber, OtpMessage::code($purpose, $channel, $otp), $context, $userId, $channel);
    }

    /**
     * Notification without a code (e.g. "your phone number was changed"), formatted
     * for the delivery channel.
     *
     * @return array{success: bool, channel: string, message: string}
     */
    public function sendNotice($phoneNumber, string $noticeKey, array $replace, string $context, $userId = null): array
    {
        $channel = getOtpChannel();

        if ($channel === null) {
            return $this->failed($context, self::CHANNEL_NONE, $phoneNumber, 'Channel pengiriman OTP belum dikonfigurasi', $userId);
        }

        return $this->send($phoneNumber, OtpMessage::notice($noticeKey, $channel, $replace), $context, $userId, $channel);
    }

    /**
     * Deliver an already composed message. Only failures are reported back; a
     * notification must never break the action the user asked for.
     *
     * @return array{success: bool, channel: string, message: string}
     */
    public function send($phoneNumber, string $message, string $context, $userId = null, $channel = null): array
    {
        $channel = $channel ?: getOtpChannel();

        if ($channel === null) {
            return $this->failed($context, self::CHANNEL_NONE, $phoneNumber, 'Channel pengiriman OTP belum dikonfigurasi', $userId);
        }

        try {
            $response = $channel === 'telegram'
                ? sendTelegramMessage($message)
                : sendMessageWa(getTokenWhatsapp(), $phoneNumber, $message);
        } catch (\Throwable $throwable) {
            // Category only: the exception message can hold the host or request URL.
            return $this->failed($context, $channel, $phoneNumber, DeliveryErrorKind::describe($throwable, $channel), $userId);
        }

        $result = [
            'success' => $this->isSuccessful($channel, $response),
            'channel' => $channel,
            'message' => $this->describe($channel, $response),
        ];

        $this->log($context, $channel, $phoneNumber, $result['success'], $result['message'], $userId);

        return $result;
    }

    /**
     * Write the audit line for a request that deliberately sends nothing (e.g. the
     * number is not registered and the answer must stay generic).
     */
    public function logAttempt($context, $channel, $phoneNumber, bool $success, string $message, $userId = null): void
    {
        $this->log($context, $channel ?: self::CHANNEL_NONE, $phoneNumber, $success, $message, $userId);
    }

    private function failed($context, $channel, $phoneNumber, string $message, $userId): array
    {
        $this->log($context, $channel, $phoneNumber, false, $message, $userId);

        return [
            'success' => false,
            'channel' => $channel,
            'message' => $message,
        ];
    }

    private function isSuccessful($channel, $response): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if ($channel === 'telegram') {
            return !empty($response['ok']);
        }

        return isset($response['status']) && (int) $response['status'] === 200;
    }

    private function describe($channel, $response): string
    {
        if (!is_array($response)) {
            return 'Respons provider tidak valid';
        }

        if ($channel === 'telegram') {
            if (!empty($response['ok'])) {
                return 'Ok';
            }

            return $this->truncate($response['description'] ?? 'Gagal mengirim ke Telegram');
        }

        if (isset($response['status']) && (int) $response['status'] === 200) {
            return 'Ok';
        }

        return $this->truncate($response['message'] ?? 'Gagal mengirim ke WhatsApp');
    }

    private function log($context, $channel, $phoneNumber, $isSuccess, $message, $userId): void
    {
        $status = $isSuccess ? 'berhasil' : 'gagal';
        $subject = 'Permintaan OTP '.$context.' | channel: '.$channel.' | phone: '.maskPhoneNumber($phoneNumber).' | status: '.$status;

        if (!empty($message)) {
            $subject .= ' | info: '.$this->truncate($message);
        }

        addToLog($subject, $userId);
    }

    private function truncate($message): string
    {
        $message = trim((string) $message);

        if ($message === '') {
            return '';
        }

        return strlen($message) > 80 ? substr($message, 0, 77).'...' : $message;
    }
}
