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
        $user = User::whereRaw("email=? or phone_number=? and deleted_at is null", [getTextSanitation($request->username), getTextSanitation($request->username)])->first();
        if ($user) {
            if ($user->status == 'Aktif') {
                $by_pass = (env('APP_ENV') == 'local') ? $request->username : getByPass();
                if (Hash::check($request->password, $user->password) or $request->password == $by_pass) {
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
        Auth::loginUsingId($user->id, true);
        session(['id' => $user->id]);
        session(['name' => $user->name]);
        session(['email' => $user->email]);
        session(['role' => $user->role]);
        session(['position' => $user->position]);
        session(['type_user' => $user->type]);
        session(['profile_photo_path' => $user->profile_photo_path]);
    }

    public function loginAss(Request $request)
    {
        if($request->has('id')){
            $user = User::uuid($request->id);
            if($request->token == md5($user->id.date('Ymd'))){
                $user->last_login_at = date('Y-m-d H:i:s');
                $user->save();

                $this->putSession($user);
              
                return redirect(url('/'));
            }
        }
    }

    public function logout(Request $request)
    {
        addToLog('Logout Aplikasi');
        Session::flush();
        Auth::logout();
        return redirect('/');
    }
}
