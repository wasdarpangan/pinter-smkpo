<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * OTP email: subject without the code, one column table
 * layout with inline CSS for Gmail/Yahoo/Outlook, plain text alternative.
 */
class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var string subject text, also used in the <title> (view data only exposes
     *  properties declared on this class, not the Mailable base class) */
    public $mailSubject;

    /** @var string */
    public $intro;

    /** @var string|null the code itself (plain text row, never an image) */
    public $code;

    /** @var string|null */
    public $closing;

    /** @var string purpose label shown next to the code */
    public $purposeLabel;

    /** @var bool the "ignore this email if you did not ask for it" footer line */
    public $showIgnoreHint = true;

    public function __construct(string $subject, string $intro, $code = null, $purposeLabel = null, $closing = null)
    {
        $this->subject($subject);
        $this->mailSubject = $subject;
        $this->intro = $intro;
        $this->code = $code;
        $this->purposeLabel = $purposeLabel;
        $this->closing = $closing;
    }

    /**
     * Security notices (e.g. credentials changed) tell the reader to act when it was
     * not them, so the "ignore this email" line would contradict the message.
     */
    public function withoutIgnoreHint(): self
    {
        $this->showIgnoreHint = false;

        return $this;
    }

    public function build()
    {
        return $this->view('emails.otp')->text('emails.otp_plain');
    }
}
