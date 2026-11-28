<?php

namespace App\Services\Otp;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\Settings\AppCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Email delivery for OTP codes and notifications.
 *
 * Availability follows the agreed rule: all eight MAIL_* values must be set AND
 * the SMTP server must answer (checked with retries, cached for 5 minutes). When
 * unavailable the caller must not offer email at all - no option, no send.
 */
class EmailChannel
{
    private const CACHE_KEY = 'otp:email:available';

    /** @var SmtpProbe */
    private $smtp;

    public function __construct(SmtpProbe $smtp)
    {
        $this->smtp = $smtp;
    }

    /**
     * Send a code by email. Same result shape as OtpSender::send().
     *
     * @return array{success: bool, channel: string, message: string}
     */
    public function sendCode(User $user, string $purpose, string $otp, string $context): array
    {
        $purposeLabel = $this->purposeLabel($purpose);

        return $this->deliver($user, $context, function () use ($user, $purpose, $otp, $purposeLabel) {
            Mail::to($user->email)->send(new OtpMail(
                OtpMessage::codeSubject($purpose),
                'Berikut kode verifikasi '.config('app.name').' untuk '.$purposeLabel.'.',
                $otp,
                $purposeLabel
            ));
        });
    }

    /**
     * Notification without a code (e.g. "your phone number changed").
     *
     * @return array{success: bool, channel: string, message: string}
     */
    public function sendNotice(User $user, string $noticeKey, array $replace, string $context): array
    {
        return $this->deliver($user, $context, function () use ($user, $noticeKey, $replace) {
            Mail::to($user->email)->send(new OtpMail(
                OtpMessage::noticeSubject($noticeKey, $replace),
                OtpMessage::notice($noticeKey, OtpMessage::CHANNEL_EMAIL, $replace)
            ));
        });
    }

    /**
     * True only when the mailer really sends over SMTP, every MAIL_* value is set
     * and the SMTP server answers.
     */
    public function isAvailable(): bool
    {
        app(AppCredentials::class)->applyMailFallback();

        return (bool) Cache::remember(self::CACHE_KEY, 300, function () {
            return $this->isConfigured() && $this->smtp->check();
        });
    }

    /**
     * The eight MAIL_* values (config/mail.php), read through config() so the
     * result survives `php artisan config:cache`.
     */
    public function isConfigured(): bool
    {
        // Host Mail di Pengaturan App terisi: host/port/user/password dari database, selain itu dari env.
        app(AppCredentials::class)->applyMailFallback();

        // Only the smtp mailer really delivers to a mail server. log/array
        // write the rendered message - including the OTP code - into the
        // application log, so they must never count as an available channel.
        if ((string) config('mail.default') !== 'smtp') {
            return false;
        }

        $values = [
            config('mail.default'),
            config('mail.mailers.smtp.host'),
            config('mail.mailers.smtp.port'),
            config('mail.mailers.smtp.username'),
            config('mail.mailers.smtp.password'),
            config('mail.mailers.smtp.encryption'),
            config('mail.from.address'),
            config('mail.from.name'),
        ];

        foreach ($values as $value) {
            if (trim((string) $value) === '') {
                return false;
            }
        }

        return true;
    }

    /** After the SMTP settings changed: check availability again on the next request. */
    public static function forgetAvailability(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function deliver(User $user, string $context, callable $send): array
    {
        if (!$this->isAvailable()) {
            return $this->record($user, $context, false, 'Email belum dikonfigurasi / SMTP tidak tersedia');
        }

        try {
            $send();
        } catch (\Throwable $throwable) {
            // Category only: mailer exceptions carry the SMTP host and port.
            return $this->record($user, $context, false, DeliveryErrorKind::describe($throwable, 'email'));
        }

        return $this->record($user, $context, true, 'Ok');
    }

    /**
     * One masked audit line per attempt; the code itself is never logged.
     *
     * @return array{success: bool, channel: string, message: string}
     */
    private function record(User $user, string $context, bool $success, string $message): array
    {
        addToLog(
            'Permintaan OTP '.$context.' | channel: email | phone: '.maskPhoneNumber($user->phone_number)
            .' | status: '.($success ? 'berhasil' : 'gagal').' | info: '.substr($message, 0, 80),
            $user->id
        );

        return ['success' => $success, 'channel' => 'email', 'message' => $message];
    }

    private function purposeLabel(string $purpose): string
    {
        return (string) trans('otp.purpose.'.$purpose, [], 'id');
    }
}
