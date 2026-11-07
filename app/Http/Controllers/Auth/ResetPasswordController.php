<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\Otp\EmailChannel;
use App\Services\Otp\OtpService;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Session keys for the reset-password failure message. They are written for
     * every request on the forgot-password page, registered number or not, so
     * the message they produce cannot reveal whether a number is registered.
     */
    public const SESSION_REQUESTED_AT = 'reset_otp_requested_at';
    public const SESSION_FAILURES = 'reset_otp_failures';

    public const MESSAGE_SESSION_ENDED = 'Sesi atur ulang kata sandi sudah berakhir. Silakan ulangi dari halaman Lupa Password.';
    public const MESSAGE_EXPIRED = 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru melalui halaman Lupa Password.';
    public const MESSAGE_LOCKED = 'Kode OTP salah terlalu banyak kali. Silakan minta kode baru melalui halaman Lupa Password.';
    public const MESSAGE_INVALID = 'Kode OTP salah. Periksa kembali kode yang Anda terima, lalu coba lagi.';

    public function confirmOTP(Request $request)
    {
        // The phone number comes from the session, never from the URL.
        $phone_number = session('reset_phone');

        // The "kirim ke email" option depends ONLY on the email channel being
        // available - never on the account behind the number. Anything account
        // specific would tell an attacker the number is registered (and leak part
        // of its email address). sendOtpEmail() re-checks the account conditions
        // on the server and answers with the same generic message either way.
        $emailOption = app(EmailChannel::class)->isAvailable();

        return view('auth.passwords.confirm_otp', compact('phone_number', 'emailOption'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'otp' => 'required',
            'password' => [
                'required',
                'confirmed',
                'string',
                'min:8',              // must be at least 8 characters in length
                'regex:/[a-z]/',      // must contain at least one lowercase letter
                'regex:/[A-Z]/',      // must contain at least one uppercase letter
                'regex:/[0-9]/',      // must contain at least one digit
                'regex:/[@$!%*#?&]/', // must contain a special character
            ],
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
            'password.min' => 'Password minimal 8 karakter!',
            'password.regex' => 'Password minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
        ]);

        // The number being verified is the one the code was sent to, taken from the
        // session so it cannot be swapped for another participant's number.
        $phoneNumber = getTextSanitation(session('reset_phone'));
        $user = $phoneNumber
            ? User::where('phone_number', $phoneNumber)->whereNull('deleted_at')->first()
            : null;

        // Active accounts and unfinished registrations may reset their password;
        // the message stays the same for every failure so the response cannot be
        // used to enumerate numbers or account states.
        $verified = $user
            && in_array($user->status, ['Aktif', 'Pengajuan'], true)
            && app(OtpService::class)->verify($user, OtpService::PURPOSE_RESET_PASSWORD, $request->otp) === OtpService::RESULT_OK;

        if ($verified) {
            $user->password = bcrypt($request->password);
            // Putuskan sesi yang sudah terbuka sebelum reset ini.
            $user->session_version = (int) $user->session_version + 1;
            $user->setRememberToken(Str::random(60));
            $user->save();
            session()->forget(['reset_phone', self::SESSION_REQUESTED_AT, self::SESSION_FAILURES]);

            addToLog('Reset password berhasil', $user->id);

            if ($user->status === 'Pengajuan') {
                // Not logged in: the registration continues where it stopped, and the
                // account only becomes Aktif after the remaining verification steps.
                Session::flush();
                Session::regenerate();
                session(['tmp_id' => $user->id]);

                return redirect(RegisterController::resumeUrl($user))
                    ->with('success', 'Password Anda berhasil direset. Pendaftaran Anda belum selesai, silakan lanjutkan verifikasi.');
            }

            return redirect('login')->with('success', 'Password Anda berhasil direset, silahkan Login dengan password yang baru.');
        }

        return back()->with('failed', $this->failureMessage($phoneNumber))->withInput(getSafeInput($request));
    }

    /**
     * Tell the user whether the code was wrong, expired or used up, without
     * telling anyone whether the number is registered. The verdict is derived
     * only from session state that sendOTP()/sendOtpEmail() write the same way
     * for every number, never from the account or its stored code, so an
     * unknown number and a registered one answer identically.
     */
    private function failureMessage($phoneNumber): string
    {
        if (empty($phoneNumber)) {
            return self::MESSAGE_SESSION_ENDED;
        }

        $failures = (int) session(self::SESSION_FAILURES, 0) + 1;
        session([self::SESSION_FAILURES => $failures]);

        $requestedAt = (int) session(self::SESSION_REQUESTED_AT, 0);
        if ($requestedAt <= 0 || now()->getTimestamp() - $requestedAt >= (int) config('otp.ttl')) {
            return self::MESSAGE_EXPIRED;
        }

        if ($failures >= (int) config('otp.max_attempts')) {
            return self::MESSAGE_LOCKED;
        }

        return self::MESSAGE_INVALID;
    }
}
