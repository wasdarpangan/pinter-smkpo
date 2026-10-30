<?php

namespace App\Services\Otp;

use App\Services\Settings\AppCredentials;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/**
 * Opens the SMTP connection once to prove the mail server is reachable before the
 * email channel is offered. Retried once before giving up.
 *
 * Kept in its own class so the health check can be replaced in tests without
 * opening real connections.
 */
class SmtpProbe
{
    /** @var int seconds */
    private $timeout;

    /** @var int */
    private $attempts;

    public function __construct()
    {
        $this->timeout = 5;
        $this->attempts = 2;
    }

    public function check(): bool
    {
        app(AppCredentials::class)->applyMailFallback();

        for ($attempt = 1; $attempt <= $this->attempts; $attempt++) {
            try {
                $transport = $this->transport();
                $transport->start();
                $transport->stop();

                return true;
            } catch (\Throwable $throwable) {
                usleep(200000 * $attempt);
            }
        }

        return false;
    }

    /**
     * Same connection settings Laravel's mailer uses (config/mail.php "smtp"):
     * implicit TLS for "ssl"/"smtps" or port 465, otherwise STARTTLS, which is
     * required when the encryption is "tls".
     */
    private function transport(): EsmtpTransport
    {
        $port = (int) config('mail.mailers.smtp.port');
        $encryption = strtolower((string) config('mail.mailers.smtp.encryption'));
        $implicitTls = in_array($encryption, ['ssl', 'smtps'], true) || $port === 465;

        $transport = new EsmtpTransport((string) config('mail.mailers.smtp.host'), $port, $implicitTls);
        $transport->getStream()->setTimeout($this->timeout);

        if (!$implicitTls && $encryption === 'tls' && method_exists($transport, 'setRequireTls')) {
            $transport->setRequireTls(true);
        }

        if ((string) config('mail.mailers.smtp.username') !== '') {
            $transport->setUsername((string) config('mail.mailers.smtp.username'));
            $transport->setPassword((string) config('mail.mailers.smtp.password'));
        }

        return $transport;
    }
}
