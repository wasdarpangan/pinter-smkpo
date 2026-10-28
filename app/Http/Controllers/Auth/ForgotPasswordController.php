<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Jobs\SendOtpMessage;
use App\Models\User;
use App\Services\Privacy\PendingRegistrationPurger;
use App\Services\Otp\EmailChannel;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $this->validateEmail($request);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            if ($user->deleted_at) {
                return $this->sendResetLinkFailedResponse($request, 'Akun user tidak aktif.');
            }
            if (!$user->email_verified_at) {
                return $this->sendResetLinkFailedResponse($request, 'Email belum terverifikasi.');
            }
        } else {
            return $this->sendResetLinkFailedResponse($request, 'Email tidak ditemukan.');
        }

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $response = $this->broker()->sendResetLink(
            $this->credentials($request)
        );

        return $response == Password::RESET_LINK_SENT
                    ? $this->sendResetLinkResponse($request, $response)
                    : $this->sendResetLinkFailedResponse($request, $response);
    }

    protected function validateEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'captcha' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
            'email.email' => 'Format email harus valid!',
            'captcha.required' => 'Wajib dikonfirmasi!',
        ]);
    }

    protected function credentials(Request $request)
    {
        return $request->only(['email']);
    }

    protected function sendResetLinkResponse(Request $request, $response)
    {
        return back()->with('status', trans($response));
    }

    protected function sendResetLinkFailedResponse(Request $request, $response)
    {
        return back()
                ->withInput($request->only(['email']))
                ->withErrors(['email' => trans($response)]);
    }

    public function broker()
    {
        return Password::broker();
    }

    public function sendOTP(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|string',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
            'string' => 'Format tidak valid!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
        ]);

        $phoneNumber = getTextSanitation($request->phone_number);
        // An unfinished registration past the retention period no longer exists.
        app(PendingRegistrationPurger::class)->purgeExpiredMatching(['phone_number' => $phoneNumber]);
        $user = User::where('phone_number', $phoneNumber)->whereNull('deleted_at')->first();

        // A registered and an unknown number must be indistinguishable. Both
        // store the number in the session (never in the URL) and answer with the
        // same message, whatever happens behind the scenes; the real outcome only
        // goes to the activity log.
        session(['reset_phone' => $phoneNumber]);
        $this->startResetOtpWindow();

        $otpService = app(OtpService::class);
        $sender     = app(OtpSender::class);
        $purpose    = OtpService::PURPOSE_RESET_PASSWORD;

        if (!$user) {
            $sender->logAttempt('reset password', getOtpChannel(), $phoneNumber, false, 'Nomor telepon tidak ditemukan');
        } elseif (!in_array($user->status, ['Aktif', 'Pengajuan'], true)) {
            // Kode reset hanya untuk akun Aktif dan pendaftaran yang belum selesai
            // (Pengajuan, yang lupa password sehingga tidak bisa login untuk
            // melanjutkan). Akun lain tidak dikirimi kode; respons ke user tetap generik.
            $sender->logAttempt('reset password', getOtpChannel(), $phoneNumber, false, 'Status akun tidak bisa reset password (status: '.$user->status.')');
        } elseif ($otpService->resendWaitingSeconds($user, $purpose) <= 0) {
            $otp = $otpService->issue($user, $purpose);

            // The response is generic, so the send itself may run in a
            // queue. With QUEUE_CONNECTION=sync it behaves exactly like the inline
            // send it replaced. The resend cooldown is set here at dispatch time
            // so a long queue cannot be used to request codes repeatedly.
            dispatch(SendOtpMessage::withCode($phoneNumber, OtpService::PURPOSE_RESET_PASSWORD, $otp, 'reset password', $user->id));
            $otpService->markResendCooldown($user, $purpose);
        }

        return redirect('password/confirm_otp')->with('success', 'Jika nomor tersebut terdaftar, kode OTP akan dikirim ke nomor Anda.');
    }

    /**
     * "Kirim kode ke email": hanya untuk akun Aktif dengan email yang sudah
     * terverifikasi dan bila channel email benar-benar tersedia. Dicek ulang di
     * server, bukan hanya dengan menyembunyikan tombol.
     */
    public function sendOtpEmail(Request $request)
    {
        $phoneNumber = getTextSanitation(session('reset_phone'));
        $user = $phoneNumber
            ? User::where('phone_number', $phoneNumber)->whereNull('deleted_at')->first()
            : null;

        $otpService = app(OtpService::class);
        $purpose    = OtpService::PURPOSE_RESET_PASSWORD;

        // Pesan tetap generik: permintaan yang tidak memenuhi syarat tidak
        // dibedakan dari yang sah.
        $message = 'Jika nomor terdaftar dan email sudah terverifikasi, kode OTP akan dikirim ke email.';

        if ($phoneNumber) {
            $this->startResetOtpWindow();
        }

        if ($user
            && $user->status === 'Aktif'
            && !empty($user->email_verified_at)
            && app(EmailChannel::class)->isAvailable()
            && $otpService->resendWaitingSeconds($user, $purpose) <= 0
        ) {
            $otp = $otpService->issue($user, $purpose);

            dispatch(SendOtpMessage::withEmailCode($purpose, $otp, 'reset password', $user->id));
            $otpService->markResendCooldown($user, $purpose);
        }

        return redirect('password/confirm_otp')->with('success', $message);
    }

    /**
     * Start the window the reset-password failure message is measured against
     * (see ResetPasswordController::failureMessage()). Called for every request,
     * whatever the outcome, so it never depends on the account behind the number.
     */
    private function startResetOtpWindow(): void
    {
        session([
            ResetPasswordController::SESSION_REQUESTED_AT => now()->getTimestamp(),
            ResetPasswordController::SESSION_FAILURES => 0,
        ]);
    }
}
