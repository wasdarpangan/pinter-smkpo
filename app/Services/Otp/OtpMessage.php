<?php

namespace App\Services\Otp;

/**
 * One place for every OTP message text, so the wording, the validity window and
 * the anti-fraud line stay identical everywhere.
 *
 * The text is chosen for the channel that will deliver it: WhatsApp may use its
 * bold markers, Telegram (parse_mode 'None') and SMS must stay plain. SMS
 * templates are kept within 160 characters.
 */
class OtpMessage
{
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_TELEGRAM = 'telegram';
    public const CHANNEL_SMS = 'sms';
    public const CHANNEL_EMAIL = 'email';

    /**
     * Message carrying a code, formatted for the delivery channel.
     *
     * @param string $purpose situation of the code (register_phone, reset_password,
     *                        change_phone, verify_email) - used as the wording
     */
    public static function code(string $purpose, string $channel, string $otp): string
    {
        return self::template('code.'.self::format($channel), self::replacements($purpose, $otp));
    }

    /**
     * Subject of the email that carries a code. Deliberately without the code, so
     * it cannot leak through notification previews.
     */
    public static function codeSubject(string $purpose): string
    {
        return self::template('code_subject', self::replacements($purpose));
    }

    /**
     * Notification without a code (e.g. "your phone number changed").
     */
    public static function notice(string $noticeKey, string $channel, array $replace = []): string
    {
        return self::template('notice.'.$noticeKey.'.'.self::format($channel), array_merge(self::replacements(), $replace));
    }

    public static function noticeSubject(string $noticeKey, array $replace = []): string
    {
        return self::template('notice_subject.'.$noticeKey, array_merge(self::replacements(), $replace));
    }

    /**
     * Text format to use for a channel: email is built from the HTML/plain views,
     * so its body falls back to the plain (SMS) variant.
     */
    private static function format(string $channel): string
    {
        return in_array($channel, [self::CHANNEL_WHATSAPP, self::CHANNEL_TELEGRAM, self::CHANNEL_SMS], true)
            ? $channel
            : self::CHANNEL_SMS;
    }

    private static function replacements(?string $purpose = null, ?string $otp = null): array
    {
        return [
            ':app' => (string) config('app.name'),
            ':minutes' => max(1, (int) round(((int) config('otp.ttl')) / 60)),
            ':purpose' => $purpose ? (string) trans('otp.purpose.'.$purpose, [], 'id') : '',
            ':otp' => (string) $otp,
            ':domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
        ];
    }

    private static function template(string $key, array $replace): string
    {
        return strtr((string) trans('otp.'.$key, [], 'id'), $replace);
    }
}
