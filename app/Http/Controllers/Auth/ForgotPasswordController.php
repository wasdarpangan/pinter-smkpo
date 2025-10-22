<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Models\User;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->isNotProduction = isNotProduction();
    }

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
            'phone_number' => 'required',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
        ]);

        $user = User::where('phone_number', getTextSanitation($request->phone_number))->whereNull('deleted_at')->first();
        if ($user) {
            do {
                $otp = random_int(100000, 999999);
                $exist = User::where('otp', $otp)->exists();
            } while ($exist);

            $user->otp           = $otp;
            $user->validity_time = now()->addMinutes(3);
            $user->save();

            $phone_number = $user->phone_number;
            $message_otp = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *".$otp."*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";

            if($this->isNotProduction){
                sendTelegramMessage($message_otp);
            } else {
                sendMessageWa(getTokenWhatsapp(), $phone_number, $message_otp);
            }

            return redirect('password/confirm_otp?phone='.$user->phone_number);
        } else {
            return back()->with('failed', 'Nomor telepon tidak ditemukan!')->withInput();
        }
    }
}
