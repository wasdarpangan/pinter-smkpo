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

        $phoneNumber = getTextSanitation($request->phone_number);
        $user = User::where('phone_number', $phoneNumber)->whereNull('deleted_at')->first();
        if ($user) {
            do {
                $otp = random_int(100000, 999999);
                $exist = User::where('otp', $otp)->exists();
            } while ($exist);

            $user->otp           = $otp;
            $user->save();

            $phone_number = $user->phone_number;
            $message_otp = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *".$otp."*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";

            $deliveryResult = $this->sendOtpNotification($phone_number, $message_otp);

            $this->logOtpRequest($phone_number, $deliveryResult['channel'], $deliveryResult['success'], $deliveryResult['message']);

            if (!$deliveryResult['success']) {
                $user->otp = null;
                $user->save();

                return back()
                    ->with('failed', 'OTP gagal dikirim. Silakan coba beberapa saat lagi.')
                    ->withInput();
            }

            return redirect('password/confirm_otp?phone='.$user->phone_number);
        } else {
            $this->logOtpRequest($phoneNumber, $this->isNotProduction ? 'telegram' : 'whatsapp', false, 'Nomor telepon tidak ditemukan');

            return back()->with('failed', 'Nomor telepon tidak ditemukan!')->withInput();
        }
    }

    protected function sendOtpNotification($phoneNumber, $messageOtp)
    {
        $channel = $this->isNotProduction ? 'telegram' : 'whatsapp';

        try {
            if ($this->isNotProduction) {
                $response = sendTelegramMessage($messageOtp);
            } else {
                $response = sendMessageWa(getTokenWhatsapp(), $phoneNumber, $messageOtp);
            }
        } catch (\Throwable $throwable) {
            return [
                'success' => false,
                'channel' => $channel,
                'message' => $throwable->getMessage(),
            ];
        }

        return [
            'success' => $this->isOtpDeliverySuccessful($channel, $response),
            'channel' => $channel,
            'message' => $this->getOtpDeliveryMessage($channel, $response),
        ];
    }

    protected function isOtpDeliverySuccessful($channel, $response)
    {
        if (!is_array($response)) {
            return false;
        }

        if ($channel === 'telegram') {
            return !empty($response['ok']);
        }

        return isset($response['status']) && (int) $response['status'] === 200;
    }

    protected function getOtpDeliveryMessage($channel, $response)
    {
        if (!is_array($response)) {
            return 'Respons provider tidak valid';
        }

        if ($channel === 'telegram') {
            if (!empty($response['ok'])) {
                return 'Ok';
            }

            return $this->truncateLogMessage($response['description'] ?? 'Gagal mengirim ke Telegram');
        }

        if (isset($response['status']) && (int) $response['status'] === 200) {
            return 'Ok';
        }

        return $this->truncateLogMessage($response['message'] ?? 'Gagal mengirim ke WhatsApp');
    }

    protected function logOtpRequest($phoneNumber, $channel, $isSuccess, $message, $userId = null)
    {
        $status = $isSuccess ? 'berhasil' : 'gagal';
        $subject = 'Permintaan OTP reset password | channel: '.$channel.' | phone: '.$this->maskPhoneNumber($phoneNumber).' | status: '.$status;

        if (!empty($message)) {
            $subject .= ' | info: '.$this->truncateLogMessage($message);
        }

        addToLog($subject, $userId);
    }

    protected function maskPhoneNumber($phoneNumber)
    {
        $phoneNumber = (string) $phoneNumber;
        $visibleDigits = 4;
        $phoneLength = strlen($phoneNumber);

        if ($phoneLength <= $visibleDigits) {
            return $phoneNumber;
        }

        return str_repeat('*', $phoneLength - $visibleDigits).substr($phoneNumber, -$visibleDigits);
    }

    protected function truncateLogMessage($message)
    {
        $message = trim((string) $message);

        if ($message === '') {
            return '';
        }

        return strlen($message) > 80 ? substr($message, 0, 77).'...' : $message;
    }
}
