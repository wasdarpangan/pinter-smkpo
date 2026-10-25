<?php

namespace Tests\Support;

use App\Services\Otp\SmtpProbe;

/**
 * SMTP health check stub for tests: no real connection is opened.
 */
class FakeSmtpProbe extends SmtpProbe
{
    /** @var bool */
    public $available = true;

    public function check(): bool
    {
        return $this->available;
    }
}
