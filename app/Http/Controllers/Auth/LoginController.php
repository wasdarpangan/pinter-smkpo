<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Session, DB, Auth;

class LoginController extends Controller
{
    public function loginForm()
    {
        // $wa = getWhatsapp('081222066089');
        // dd($wa);
        if (session()->has('id')) {
            return redirect('dashboard');
        } else {
            return view('auth.login');
        }
    }

    public function loginProcess(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
            // hanya wajib captcha jika production
            'g-recaptcha-response' => (config('app.env') === 'production') ? 'required|captcha' : '',
            // 'g-recaptcha-response' => 'required|captcha',
        ], [
            'required' => 'Wajib diisi!',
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
        if ($user) {
            if ($user->status == 'Aktif') {
                if (Hash::check($request->password, $user->password)) {
                    $error = false;
                }
            }
        }

        if ($error) {
            return redirect('/')->with('failed', 'Email/No WA dan Password tidak sesuai!')->withInput();
        } else {
            return static::putSessionLogin($user);
        }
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
            return redirect('/')->with('failed', 'Permintaan kembali ke akun admin tidak valid.');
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
            return redirect('/')->with('failed', 'Akun admin tidak aktif. Silakan login kembali.');
        }

        $admin->last_login_at = date('Y-m-d H:i:s');
        $admin->save();
        $this->putSession($admin);
        addToLog('Kembali ke akun admin dari login pengguna');

        return redirect(url('/'));
    }

    public function logout(Request $request)
    {
        addToLog('Logout Aplikasi');
        Session::flush();
        Auth::logout();
        return redirect('/');
    }
}
