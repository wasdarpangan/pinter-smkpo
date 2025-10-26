<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use Storage, Session, Cache;

class RegisterController extends Controller
{

    public function __construct()
    {
        $this->isNotProduction = isNotProduction();
    }

    public function showRegistrationForm()
    {
        if(!empty(session('tmp_id'))){
            return redirect('register/confirm_otp?id='.session('tmp_id'))->with('warning', 'Pendaftaran anda belum selesai, mohon untuk diselesaikan!');;
        }

        $data = [];
        $data['type_regis'] = ['Pelaku Usaha'=>'Pelaku Usaha','Pengawas'=>'Pengawas'];
        $data['type_regis_detail'] = getListPelakuUsaha();

        return view('auth.register',compact('data'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:100|unique:users,email',
            'password' => [
                'required',
                'string',
                'min:8',              // must be at least 8 characters in length
                'regex:/[a-z]/',      // must contain at least one lowercase letter
                'regex:/[A-Z]/',      // must contain at least one uppercase letter
                'regex:/[0-9]/',      // must contain at least one digit
                'regex:/[@$!%*#?&]/', // must contain a special character
            ],
            'password_confirmation' => 'required|same:password',
            'name' => 'required|max:255',
            'nik' => 'required|numeric|digits:16|unique:users,nik',
            'phone_number' => 'required|min:10|max:14|unique:users,phone_number',
            'address' => 'required|max:255',
            'company_name' => 'required|max:255',
            'file_letter_assignment' => 'required|mimes:PDF,Pdf,pdf|max:2048',
            'g-recaptcha-response' => 'required|captcha',
            'type' => 'required',
            'position' => 'required|max:350',
            'nip' => 'max:18'
        ], [
            'required' => 'Wajib diisi!',
            'password.min' => 'Password minimal 8 karakter!',
            'password.regex' => 'Password minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!',
            'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
            'nik.unique' => 'NIK sudah terdaftar didatabase!',
            'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
            'file_letter_assignment.mimes' => 'Format file wajib PDF!',
            'file_letter_assignment.max' => 'Ukuran file maksimal 2MB!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
            'g-recaptcha-response.captcha' => 'Konfirmasi reCAPTCHA gagal atau kedaluwarsa. Mohon coba lagi.',
            'nip.max' => 'NIP maksimal 18 karakter!',
        ]);

        // check active phone move after registration
        // $wa = getWhatsapp(getTextSanitation($request->phone_number));
        // if ($wa['status'] != 'OK' || ($wa['status'] == 'OK' && $wa['status_wa'] != 'online')) {
        //     return back()->with('failed', 'Nomor WhatsApp yang dimasukkan tidak tersedia!')->withInput();
        // }


        if($this->isNotProduction){
            $telegram = getTelegramUser();
            if ($telegram['status'] != 'OK') {
                return back()->with('failed', 'Telegram Chat ID tidak tersedia atau tidak valid!')->withInput();
            }
        }
        
        $destinationPath = null;
        if ($request->hasFile('file_letter_assignment')) {
            $uploaded = $request->file('file_letter_assignment');
            $extension = $uploaded->getClientOriginalExtension();

            $filename = Str::uuid()->toString().'.'.$extension;
            $destinationPath = 'letter_of_assignment/'.$filename;

            $scanFile = scanFileForBackdoors($request->file('file_letter_assignment')->getRealPath());
            if(!empty($scanFile)){
                return redirect('/register')->with('failed', 'File contains malicious content, mohon menggunakan File (Surat Penugasan) yang benar!');
            }

            Storage::put($destinationPath, file_get_contents($request->file('file_letter_assignment')->getRealPath()));
        } else {
            return back()->with('failed', 'Tidak ada file surat penugasan yang diunggah!')->withInput();
        }

        do {
            $otp = random_int(100000, 999999);
            $exist = User::where('otp', $otp)->exists();
        } while ($exist);

        $user = User::create([
            'email'                  => $request->email,
            'password'               => bcrypt($request->password),
            'name'                   => getTextSanitation($request->name),
            'nik'                    => getTextSanitation($request->nik),
            'phone_number'           => getTextSanitation($request->phone_number),
            'address'                => getTextSanitation($request->address),
            'company_name'           => getTextSanitation($request->company_name),
            'type'                   => getTextSanitation($request->type),
            'type_detail'            => !empty($request->type_detail) ? getTextSanitation($request->type_detail) : null,
            'position'               => getTextSanitation($request->position),
            'nip'                    => getTextSanitation($request->nip),
            'file_letter_assignment' => $destinationPath,
            'role'                   => 'Peserta',
            'status'                 => 'Pengajuan',
            'otp'                    => $otp,
            'validity_time'          => now()->addMinutes(3),
        ]);

        $phone_number = $user->phone_number;
        $message_otp = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *".$otp."*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";

        if($this->isNotProduction){
            sendTelegramMessage($message_otp);
        } else {
            sendMessageWa(getTokenWhatsapp(), $phone_number, $message_otp);
        }
        // set session temporary id
        session(['tmp_id' => $user->id]);

        $cacheKey = 'otp_timer_' . $user->id;

        if (!Cache::has($cacheKey)) {
            Cache::put($cacheKey, now()->addMinutes(1), 60);
        }

        return redirect('register/confirm_otp?id='.$user->id);
    }

    public function confirmOTP(Request $request)
    {
        if ($request->has('id')) {            
            $user = User::uuid($request->id);
            if($user->status == 'Aktif'){
                abort(404);
            }

            $cacheKey       = 'otp_timer_' . $user->id;
            $otpTimerEndsAt = Cache::get($cacheKey);
            $remainingTime  = $otpTimerEndsAt ? $otpTimerEndsAt->diffInSeconds(now()) : 0;

            return view('auth.register_confirm_otp', compact('user', 'remainingTime'));
        } else {
            abort(404);
        }
    }

    public function changeNumber(Request $request)
    {
        if ($request->has('id')) {
            $user = User::uuid($request->id);
            if($user->status == 'Aktif'){
                abort(404);
            }
            return view('auth.register_change_number', compact('user'));
        } else {
            abort(404);
        }
    }

    public function deleteUser(Request $request)
    {
        if ($request->has('id')) {
            $user = User::uuid($request->id);
            $name = $user->name;
            if($user->status == 'Aktif'){
                abort(404);
            }
            
            $user->delete();
            Session::flush();
            
            return redirect('/register')->with('success', 'Akun anda berhasil dihapus disistem!');

        } else {
            abort(404);
        }
    }

    public function resendOTP(Request $request)
    {
        $user = User::uuid($request->id);

        if($this->isNotProduction){
            $telegram = getTelegramUser();
            if ($telegram['status'] != 'OK') {
                return redirect('register/confirm_otp?id='.$user->id)->with('failed', 'Telegram Chat ID tidak tersedia atau tidak valid!');
            }
        } else {
            $wa = getWhatsapp($user->phone_number);
            if ($wa['status'] != 'OK' || ($wa['status'] == 'OK' && $wa['status_wa'] != 'online')) {
                return redirect('register/confirm_otp?id='.$user->id)->with('failed', 'Nomor WhatsApp ('.$user->phone_number.') tidak tersedia!');
            }
        }

        do {
            $otp = random_int(100000, 999999);
            $exist = User::where('otp', $otp)->exists();
        } while ($exist);

        $user->otp           = $otp;
        $user->validity_time = now()->addMinutes(3);
        $user->save();

        $cacheKey = 'otp_timer_' . $user->id;
        Cache::put($cacheKey, now()->addMinutes(1), 60);

        $phone_number = $user->phone_number;
        $message      = '';
        $message_otp  = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *" . $otp . "*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";
        
        if($this->isNotProduction){
            sendTelegramMessage($message_otp);
            $message = 'Kode OTP kamu berhasil dikirim ke Bot Telegram ('.$telegram['title'].')';
        } else {
            sendMessageWa(getTokenWhatsapp(), $phone_number, $message_otp);
            $message = 'Kode OTP kamu berhasil dikirim ke Nomor WhatsApp ('.$phone_number.')';
        }



        return redirect('register/confirm_otp?id='.$user->id)->with('success', $message);
    }

    public function verificationRegistration(Request $request)
    {
        $request->validate([
            'otp'                  => 'required',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required'                      => 'Wajib diisi!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
            'g-recaptcha-response.captcha'  => 'Konfirmasi reCAPTCHA gagal atau kedaluwarsa. Mohon coba lagi.',
        ]);

        $user = User::uuid($request->id);
        if ($user->otp == $request->otp && $user->validity_time > now()) {
            $user->status                   = 'Aktif';
            $user->phone_number_verified_at = date('Y-m-d H:i:s');
            $user->otp                      = null;
            $user->save();
            return LoginController::putSessionLogin($user);
        } else {
            $message = 'Kode OTP tidak sesuai!';

            if($user->validity_time < now()){
                $message = 'Kode OTP sudah kedaluwarsa!';
            }

            return back()->with('failed', $message)->withInput();
        }
    }

    public function changeNumberWhatsapp(Request $request)
    {
        $request->validate([
            'new_phone_number'     => 'required|min:10|max:14|unique:users,phone_number',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required'                      => 'Wajib diisi!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
            'g-recaptcha-response.captcha'  => 'Konfirmasi reCAPTCHA gagal atau kedaluwarsa. Mohon coba lagi.',
        ]);

        $message      = '';

        $user = User::uuid($request->id);
        if ($user->phone_number != $request->new_phone_number) {
            $user->phone_number = getTextSanitation($request->new_phone_number);
            do {
                $otp = random_int(100000, 999999);
                $exist = User::where('otp', $otp)->exists();
            } while ($exist);
    
            $user->otp = $otp;
            $user->validity_time = now()->addMinutes(5);
            $user->validity_time = now()->addMinutes(3);
            $user->save();
    
            $phone_number = $user->phone_number;
            $message_otp  = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *" . $otp . "*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";

            if($this->isNotProduction){
                sendTelegramMessage($message_otp);
                $message = 'Kode OTP kamu berhasil dikirim ke Nomor Telegram ('.$user->telegram_id.')';
            } else {
                sendMessageWa(getTokenWhatsapp(), $phone_number, $message_otp);
                $message = 'Kode OTP kamu berhasil dikirim ke Nomor WhatsApp ('.$user->phone_number.')';
            }


            return redirect('register/confirm_otp?id='.$user->id)->with('success', $message);
        } else {
            return back()->with('failed', 'Nomor yang Anda masukkan sama dengan nomor sebelumnya. Mohon masukkan nomor yang berbeda.')->withInput();
        }
    }

    public function registerSuccessfully(Request $request)
    {
        return view('auth.register_success');
    }
}
