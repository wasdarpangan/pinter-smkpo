<?php

namespace App\Jobs;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\Settings\AppCredentials;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Email to every Super Admin after the SMTP, WatZap or SIASN credentials in Pengaturan
 * were changed or cleared: who, when (WIB), which set and which fields - never
 * a credential value.
 *
 * Which SMTP sends it: when the SMTP credentials themselves changed, each email
 * is first sent through the SMTP that was in use BEFORE the change, and only
 * when that fails (or there was none) through the SMTP in use now. Changed to an
 * SMTP server under someone else's control, the warning still leaves through the
 * old, trusted server; changed because the old server was broken, the new one
 * delivers it. Each recipient gets at most one email.
 *
 * A failed send never undoes the saved settings: it is caught, written to the
 * application log and summarised in Log Aktivitas (no retries, so a recipient
 * is never mailed twice).
 *
 * The payload may carry the previous SMTP password, so it is stored encrypted
 * (the `jobs`/`failed_jobs` tables never hold it in plaintext).
 */
class SendCredentialChangeNotice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const SET_SMTP = 'SMTP';
    public const SET_WATZAP = 'WatZap';
    public const SET_SIASN = 'SIASN';

    /** @var int */
    public $tries = 1;

    /** @var string Crypt::encryptString() of the payload */
    private $encryptedPayload;

    /**
     * @param string $set self::SET_SMTP, self::SET_WATZAP or self::SET_SIASN
     * @param string $action "mengubah" or "menghapus"
     * @param string[] $fields field labels, never values
     * @param string[] $recipientIds Super Admin user ids, fixed at the moment of the change
     * @param array|null $previousSmtp SMTP mailer config in use before an SMTP change
     */
    public function __construct(string $set, string $action, array $fields, string $actorName, string $changedAt, array $recipientIds, ?array $previousSmtp = null)
    {
        $this->encryptedPayload = Crypt::encryptString((string) json_encode([
            'set' => $set,
            'action' => $action,
            'fields' => array_values($fields),
            'actor' => $actorName,
            'at' => $changedAt,
            'recipients' => array_values($recipientIds),
            'previous_smtp' => $previousSmtp,
        ]));
    }

    /** Readable payload (tests, debugging); no credential value except the previous SMTP config. */
    public function payload(): array
    {
        return (array) json_decode(Crypt::decryptString($this->encryptedPayload), true);
    }

    public function handle(AppCredentials $credentials): void
    {
        $payload = $this->payload();
        $recipients = User::whereIn('id', (array) ($payload['recipients'] ?? []))->get();
        if ($recipients->isEmpty()) {
            return;
        }

        $transports = $this->transports($credentials, $payload['previous_smtp'] ?? null);
        $failed = 0;

        foreach ($recipients as $recipient) {
            if (trim((string) $recipient->email) === '') {
                continue;
            }

            if (!$this->deliverTo($recipient, $payload, $transports)) {
                $failed++;
            }
        }

        if ($failed > 0) {
            addToLog('Notifikasi perubahan kredensial '.$payload['set'].' gagal dikirim ke '.$failed.' dari '.$recipients->count().' Super Admin');
        }
    }

    public static function message(array $payload): OtpMail
    {
        $fields = (array) ($payload['fields'] ?? []);
        $set = (string) $payload['set'];
        $subject = 'Kredensial '.$set.' di Pengaturan '.($payload['action'] === 'menghapus' ? 'dihapus' : 'diubah');

        $intro = 'Super Admin '.$payload['actor'].' '.$payload['action'].' kredensial '.$set
            .' di Pengaturan pada '.$payload['at'].'. '
            .($payload['action'] === 'menghapus'
                ? 'Isian yang dihapus: '.implode(', ', $fields).'; aplikasi kini memakai kredensial '.$set.' dari environment bila tersedia.'
                : 'Field yang berubah: '.implode(', ', $fields).'.')
            .' Nilai kredensial tidak dicantumkan di email ini.';

        return (new OtpMail($subject, $intro, null, null, 'Jika bukan Anda, segera ganti password dan periksa Pengaturan.'))
            ->withoutIgnoreHint();
    }

    /**
     * Ordered SMTP configs to try, keyed by a label for the log. null means "the
     * default mailer as configured" (MAIL_MAILER is not smtp, e.g. log/array).
     *
     * @return array<string, array|null>
     */
    protected function transports(AppCredentials $credentials, ?array $previousSmtp): array
    {
        if ((string) config('mail.default') !== 'smtp') {
            return ['default' => null];
        }

        $credentials->applyMailFallback();
        $current = $credentials->activeSmtp();

        $transports = [];
        if ($previousSmtp !== null && trim((string) ($previousSmtp['host'] ?? '')) !== '') {
            $transports['sebelum perubahan'] = $previousSmtp;
        }
        if ($current !== null && $current !== $previousSmtp) {
            $transports['saat ini'] = $current;
        }

        return $transports;
    }

    /** @param array<string, array|null> $transports */
    private function deliverTo(User $recipient, array $payload, array $transports): bool
    {
        if ($transports === []) {
            Log::warning('Notifikasi perubahan kredensial tidak dikirim: SMTP belum dikonfigurasi.', ['set' => $payload['set'], 'user_id' => $recipient->id]);

            return false;
        }

        foreach ($transports as $label => $smtp) {
            try {
                $this->send($recipient->email, self::message($payload), $smtp);

                return true;
            } catch (\Throwable $throwable) {
                Log::warning('Notifikasi perubahan kredensial gagal dikirim.', [
                    'set' => $payload['set'],
                    'user_id' => $recipient->id,
                    'smtp' => $label,
                    'info' => substr($throwable->getMessage(), 0, 80),
                ]);
            }
        }

        return false;
    }

    /**
     * SMTP mailer config for the notice: the given SMTP with a bounded timeout
     * (mail.credential_notice_timeout, default 10 seconds).
     */
    public static function mailerConfig(array $smtp): array
    {
        $smtp['timeout'] = max(1, (int) config('mail.credential_notice_timeout', 10));

        return $smtp;
    }

    /**
     * The job itself failed (e.g. the payload cannot be decrypted after an
     * APP_KEY change). Only the exception class is logged: its message could
     * carry a value.
     */
    public function failed(\Throwable $exception): void
    {
        Log::warning('Job notifikasi perubahan kredensial gagal diproses.', ['exception' => get_class($exception)]);
        addToLog('Notifikasi perubahan kredensial gagal diproses');
    }

    /** Send through one SMTP config (null: the default mailer). Overridden in tests. */
    protected function send(string $email, OtpMail $mail, ?array $smtp): void
    {
        if ($smtp === null) {
            Mail::to($email)->send($mail);

            return;
        }

        $name = 'credential_notice';
        config(['mail.mailers.'.$name => self::mailerConfig($smtp)]);
        Mail::purge($name);
        try {
            Mail::mailer($name)->to($email)->send($mail);
        } finally {
            Mail::purge($name);
            config(['mail.mailers.'.$name => null]);
        }
    }
}
