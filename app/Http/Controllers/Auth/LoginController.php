<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Services\Privacy\PendingRegistrationPurger;
use App\Services\Privacy\UserDataEraser;
use Session, DB, Auth;

class LoginController extends Controller
{
    public function loginForm()
    {
        // $wa = getWhatsapp('081222066089');
        // dd($wa);
        app(PendingRegistrationPurger::class)->scheduleDailyPurge();

        if (session()->has('id')) {
            return redirect('dashboard');
        } else {
            return view('auth.login');
        }
    }

    public function loginProcess(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            // hanya wajib captcha jika production
            'g-recaptcha-response' => (config('app.env') === 'production') ? 'required|captcha' : '',
            // 'g-recaptcha-response' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
            'string' => 'Format tidak valid!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
        ]);
        
        $error = true;
        $username = getTextSanitation($request->username);
        // Kondisi email/No WA dikelompokkan agar akun nonaktif (deleted_at terisi) ditolak untuk kedua cara login.
        $user = User::where(function ($query) use ($username) {
                $query->where('email', $username)->orWhere('phone_number', $username);
            })
            ->whereNull('deleted_at')
            ->first();
        // A registration left unfinished past the retention period no longer exists.
        if ($user && app(PendingRegistrationPurger::class)->isExpired($user)) {
            app(UserDataEraser::class)->erase($user);
            $user = null;
        }
        if ($user) {
            if ($user->status == 'Aktif') {
                if (Hash::check($request->password, $user->password)) {
                    $error = false;
                }
            } elseif ($user->status == 'Pengajuan' && Hash::check($request->password, $user->password)) {
                // Registration was never finished (e.g. the session expired while
                // waiting for the OTP): restore the registration session instead of
                // locking the participant out.
                return $this->resumeRegistration($user);
            }
        }

        if ($error) {
            // getSafeInput() keeps the password out of the flashed input.
            return redirect('login')->with('failed', 'Email/No WA dan Password tidak sesuai!')->withInput(getSafeInput($request));
        } else {
            return static::putSessionLogin($user);
        }
    }

    /**
     * Continue an unfinished registration. The participant is *not* logged in:
     * only the registration session is restored, and the OTP step still has to be
     * passed before the account becomes active.
     */
    private function resumeRegistration($user)
    {
        Session::flush();
        Session::regenerate();
        session(['tmp_id' => $user->id]);

        addToLog('Melanjutkan pendaftaran yang belum selesai', $user->id);

        return redirect(RegisterController::resumeUrl($user))
            ->with('warning', 'Pendaftaran Anda belum selesai. Silakan lanjutkan verifikasi kode OTP.');
    }

    public static function putSessionLogin($user) 
    {
        Session::flush();
        $user->last_login_at = date('Y-m-d H:i:s');
        $user->save();

        Auth::loginUsingId($user->id, true);
        session(['id' => $user->id]);
        session(['name' => $user->name]);
        session(['email' => $user->email]);
        session(['role' => $user->role]);
        session(['position' => $user->position]);
        session(['type_user' => $user->type]);
        session(['profile_photo_path' => $user->profile_photo_path]);
        // Dipakai AuthSession untuk memutus sesi lama setelah reset password.
        session(['session_version' => (int) $user->session_version]);

        addToLog('Login Aplikasi');

        return redirect('dashboard');
    }

    public static function putSession($user)
    {
        Session::flush();
        // A new session ID on every account switch prevents session fixation.
        Session::regenerate();
        Auth::loginUsingId($user->id, true);
        session(['id' => $user->id]);
        session(['name' => $user->name]);
        session(['email' => $user->email]);
        session(['role' => $user->role]);
        session(['position' => $user->position]);
        session(['type_user' => $user->type]);
        session(['profile_photo_path' => $user->profile_photo_path]);
        session(['session_version' => (int) $user->session_version]);
    }

    /**
     * "Back Login User": returns an admin to their own account after using "Login Pengguna"
     * in Manajemen User. Only valid in the same browser session that started it: the id must
     * equal the admin_id stored in the session and the token must equal the random token
     * created at that moment (see ManagementController, action loginAss).
     */
    public function loginAss(Request $request)
    {
        $adminId = (string) session('admin_id', '');
        $expectedToken = (string) session('impersonation_token', '');
        $isSameSession = $adminId !== '' && $expectedToken !== ''
            && hash_equals($adminId, (string) $request->id)
            && hash_equals($expectedToken, (string) $request->token);

        if (!$isSameSession) {
            return redirect('login')->with('failed', 'Permintaan kembali ke akun admin tidak valid.');
        }

        // The admin account must still be active and still have an admin role.
        $admin = User::where('id', $adminId)
            ->whereIn('role', ['Super Admin', 'Admin'])
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->first();

        if (!$admin) {
            Session::flush();
            Auth::logout();
            return redirect('login')->with('failed', 'Akun admin tidak aktif. Silakan login kembali.');
        }

        $impersonatedId = session('id');
        $admin->last_login_at = date('Y-m-d H:i:s');
        $admin->save();
        $this->putSession($admin);
        addToLog('Selesai login sebagai pengguna '.$impersonatedId.', kembali ke akun admin');

        return redirect('dashboard');
    }

    public function logout(Request $request)
    {
        addToLog('Logout Aplikasi');
        Session::flush();
        Auth::logout();
        return redirect('login');
    }
}
