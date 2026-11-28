<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

/**
 * Coarse category of an OTP delivery failure (SMTP, WhatsApp, Telegram).
 *
 * Exception messages from mailers and HTTP clients usually carry the host, port
 * or request URL (a Telegram URL even holds the bot token), and the activity log
 * is readable by Admin. Callers therefore log and return the category only; the
 * message is inspected here and never leaves this class.
 */
class DeliveryErrorKind
{
    public const TIMEOUT = 'timeout';
    public const DNS = 'dns';
    public const REFUSED = 'refused';
    public const TLS = 'tls';
    public const AUTH = 'auth';
    public const OTHER = 'other';

    public static function of(\Throwable $throwable): string
    {
        $message = strtolower($throwable->getMessage());

        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return self::TIMEOUT;
        }
        if (str_contains($message, 'getaddrinfo') || str_contains($message, 'could not resolve')
            || str_contains($message, 'name or service not known') || str_contains($message, 'no such host')) {
            return self::DNS;
        }
        if (str_contains($message, 'refused')) {
            return self::REFUSED;
        }
        if (str_contains($message, 'ssl') || str_contains($message, 'tls') || str_contains($message, 'certificate')
            || str_contains($message, 'crypto')) {
            return self::TLS;
        }
        if (str_contains($message, 'authenticat') || str_contains($message, 'username and password')
            || preg_match('/\b(535|534|530)\b/', $message) || str_contains($message, 'unauthorized')) {
            return self::AUTH;
        }

        return self::OTHER;
    }

    /**
     * Activity-log text for a failed delivery, e.g. "error: timeout". The server
     * log gets the exception class as well, still without the message.
     */
    public static function describe(\Throwable $throwable, string $channel): string
    {
        $kind = self::of($throwable);

        Log::warning('Pengiriman OTP gagal', [
            'channel' => $channel,
            'error_kind' => $kind,
            'exception' => get_class($throwable),
        ]);

        return 'error: '.$kind;
    }
}
