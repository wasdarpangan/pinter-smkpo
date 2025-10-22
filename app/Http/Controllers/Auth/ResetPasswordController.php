<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Validation\Rules;
use App\Models\User;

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

    public function confirmOTP(Request $request)
    {
        $phone_number = $request->phone ?? null;
        return view('auth.passwords.confirm_otp', compact('phone_number'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'phone_number' => 'required',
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

        $user = User::where('phone_number', getTextSanitation($request->phone_number))
                    ->where('otp', getTextSanitation($request->otp))
                    ->where('validity_time', '>', now())
                    ->whereNull('deleted_at')->first();
        if ($user) {
            $user->password = bcrypt($request->password);
            $user->otp = null;
            $user->save();
            return redirect('/')->with('success', 'Password Anda berhasil direset, silahkan Login dengan password yang baru.');
        } else {
            return back()->with('failed', 'Nomor Whatsapp / OTP tidak sesuai!')->withInput();
        }
    }
}
