<?php

namespace Tests\Feature;

use App\Services\Otp\OtpMessage;
use App\Services\Otp\OtpService;
use Tests\TestCase;

/**
 * One template per situation and delivery channel.
 *
 * The wording/format rules are checked here: WhatsApp may use bold markers,
 * Telegram and SMS must stay plain, SMS must fit one segment, and the email
 * subject must never carry the code.
 */
class OtpMessageTest extends TestCase
{
    private const OTP = '123456';

    public function test_whatsapp_code_message_uses_bold_and_mentions_the_purpose()
    {
        $message = OtpMessage::code(OtpService::PURPOSE_REGISTER_PHONE, OtpMessage::CHANNEL_WHATSAPP, self::OTP);

        $this->assertStringContainsString('*'.self::OTP.'*', $message);
        $this->assertStringContainsString('pendaftaran akun', $message);
        $this->assertStringContainsString('Berlaku 5 menit', $message);
        $this->assertStringContainsString('petugas', $message);
        $this->assertStringNotContainsString(':otp', $message);
    }

    public function test_telegram_and_sms_messages_are_plain_text()
    {
        foreach ([OtpMessage::CHANNEL_TELEGRAM, OtpMessage::CHANNEL_SMS] as $channel) {
            $message = OtpMessage::code(OtpService::PURPOSE_RESET_PASSWORD, $channel, self::OTP);

            $this->assertStringContainsString(self::OTP, $message);
            $this->assertStringContainsString('reset password', $message);
            $this->assertStringNotContainsString('*', $message, $channel.' must not use bold markers');
        }
    }

    public function test_sms_messages_fit_one_segment_for_every_purpose()
    {
        $purposes = [
            OtpService::PURPOSE_REGISTER_PHONE,
            OtpService::PURPOSE_RESET_PASSWORD,
            OtpService::PURPOSE_CHANGE_PHONE,
            'verify_email',
        ];

        foreach ($purposes as $purpose) {
            $message = OtpMessage::code($purpose, OtpMessage::CHANNEL_SMS, self::OTP);

            $this->assertLessThanOrEqual(160, mb_strlen($message), 'SMS template too long for '.$purpose);
        }
    }

    public function test_sms_message_carries_the_autofill_hint()
    {
        $message = OtpMessage::code(OtpService::PURPOSE_REGISTER_PHONE, OtpMessage::CHANNEL_SMS, self::OTP);

        $this->assertStringContainsString('@'.parse_url(config('app.url'), PHP_URL_HOST).' #'.self::OTP, $message);
    }

    public function test_email_subject_never_contains_the_code()
    {
        $subject = OtpMessage::codeSubject(OtpService::PURPOSE_RESET_PASSWORD);

        $this->assertStringContainsString(config('app.name'), $subject);
        $this->assertStringContainsString('reset password', $subject);
        $this->assertStringNotContainsString(self::OTP, $subject);
    }

    public function test_notice_message_never_contains_a_code_and_replaces_its_placeholder()
    {
        foreach ([OtpMessage::CHANNEL_WHATSAPP, OtpMessage::CHANNEL_TELEGRAM, OtpMessage::CHANNEL_SMS] as $channel) {
            $message = OtpMessage::notice('phone_changed', $channel, [':phone' => '********7890']);

            $this->assertStringContainsString('********7890', $message);
            $this->assertStringNotContainsString(':phone', $message);
            $this->assertStringNotContainsString(':otp', $message);
        }

        // The masked number itself contains '*', so only the bold marker is checked.
        $this->assertStringNotContainsString('*'.config('app.name').'*', OtpMessage::notice('phone_changed', OtpMessage::CHANNEL_SMS, [':phone' => '********7890']));
        $this->assertStringContainsString('ganti', OtpMessage::noticeSubject('phone_changed'));
    }

    public function test_unknown_channel_falls_back_to_plain_text()
    {
        $message = OtpMessage::code(OtpService::PURPOSE_REGISTER_PHONE, 'email', self::OTP);

        $this->assertStringContainsString(self::OTP, $message);
        $this->assertStringNotContainsString('*', $message);
    }
}
