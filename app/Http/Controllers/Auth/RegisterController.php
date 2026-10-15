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
use Storage, Session;

class RegisterController extends Controller
{
    public $isNotProduction;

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
        $data['is_not_production'] = $this->isNotProduction;

        return view('auth.register',compact('data'));
    }

    private function authSiasn()
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/auth/login?'.http_build_query([
                'username' => config('siasn.username'),
                'password' => config('siasn.password'),
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json'
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return json_decode($response, true);
    }

    private function getEmployeeSiasnByNip($nip)
    {
        try {
            $auth = $this->authSiasn();
            if (($auth['status'] ?? null) !== 'OK' || empty($auth['access_token'])) {
                return [
                    'status' => 'ERROR',
                    'message' => 'Gagal melakukan autentikasi ke SIASN.'
                ];
            }

            if (!preg_match('/^[0-9]{18}$/', (string) $nip)) {
                return [
                    'status' => 'ERROR',
                    'message' => 'NIP wajib 18 digit angka.'
                ];
            }

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/employee/'.$nip,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'Authorization: Bearer '.$auth['access_token']
                ),
            ));

            $response = curl_exec($curl);
            curl_close($curl);

            $result = json_decode($response, true);
            $employee = $result['data'] ?? null;
            if (empty($employee) || !array_key_exists('nip', $employee)) {
                return [
                    'status' => 'ERROR',
                    'message' => 'NIP ('.$nip.') tidak ditemukan pada SIASN.'
                ];
            }

            return [
                'status' => 'OK',
                'data' => [
                    'nip' => $employee['nip'] ?? null,
                    'name' => $employee['namalengkap'] ?? null,
                    'position' => $employee['jabatan']['nama_jabatan'] ?? null,
                    'email' => $employee['email'] ?? null,
                    'work_unit_name' => $employee['satker']['satker_top_nama'] ?? null,
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'ERROR',
                'message' => 'Gagal mengambil data SIASN.'
            ];
        }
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
            'type' => 'required|in:Pelaku Usaha,Pengawas',
            'type_detail' => 'required_if:type,Pelaku Usaha',
            'position' => 'required|max:350',
            'nip' => 'nullable|max:18'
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
            'type.in' => 'Jenis pendaftaran tidak valid!',
            'type_detail.required_if' => 'Jenis Pelaku Usaha wajib dipilih!',
            'nip.max' => 'NIP maksimal 18 karakter!',
        ]);

        $name = getTextSanitation($request->name);
        $email = getTextSanitation($request->email);
        $companyName = getTextSanitation($request->company_name);
        $position = getTextSanitation($request->position);
        $nip = getTextSanitation($request->nip);

        if ($request->type === 'Pengawas') {
            if (!preg_match('/^[0-9]{18}$/', (string) $nip)) {
                return back()->with('failed', 'Untuk Pengawas, NIP wajib 18 digit angka.')->withInput();
            }

            $employeeSiasn = $this->getEmployeeSiasnByNip($nip);
            if (($employeeSiasn['status'] ?? 'ERROR') !== 'OK') {
                return back()->with('failed', $employeeSiasn['message'] ?? 'Data Pengawas pada SIASN tidak valid.')->withInput();
            }

            $employeeData = $employeeSiasn['data'] ?? [];
            if (empty($employeeData['name']) || empty($employeeData['position']) || empty($employeeData['email']) || empty($employeeData['work_unit_name'])) {
                return back()->with('failed', 'Data SIASN tidak lengkap. Mohon hubungi administrator.')->withInput();
            }

            if (User::where('email', $employeeData['email'])->exists()) {
                return back()->with('failed', 'Email SIASN sudah terdaftar didatabase, gunakan akun yang sudah terdaftar!')->withInput();
            }

            // For Pengawas, sensitive identity fields must follow SIASN source data.
            $name = getTextSanitation($employeeData['name']);
            $position = getTextSanitation($employeeData['position']);
            $email = getTextSanitation($employeeData['email']);
            $companyName = getTextSanitation($employeeData['work_unit_name']);
            $nip = getTextSanitation($employeeData['nip']);
        }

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
            'email'                  => $email,
            'password'               => bcrypt($request->password),
            'name'                   => $name,
            'nik'                    => getTextSanitation($request->nik),
            'phone_number'           => getTextSanitation($request->phone_number),
            'address'                => getTextSanitation($request->address),
            'company_name'           => $companyName,
            'type'                   => getTextSanitation($request->type),
            'type_detail'            => !empty($request->type_detail) ? getTextSanitation($request->type_detail) : null,
            'position'               => $position,
            'nip'                    => $nip,
            'file_letter_assignment' => $destinationPath,
            'role'                   => 'Peserta',
            'status'                 => 'Pengajuan',
            'otp'                    => $otp,

        ]);

        $phone_number = $user->phone_number;
        $message_otp = "*Halo Sobat ".config('app.name')."*\n\nKode verifikasi (OTP) kamu: *".$otp."*\nSsst ini kode rahasia. Demi keamanan akunmu, jangan kasih kode ini ke siapapun.\n\nPesan ini otomatis, tidak perlu dibalas.";

        if($this->isNotProduction){
            sendTelegramMessage($message_otp);
        } else {
            sendMessageWa(getTokenWhatsapp(), $phone_number, $message_otp);
        }

        session(['tmp_id' => $user->id]);
        $sessionKey = 'otp_timer_' . $user->id;
        session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

        return redirect('register/confirm_otp?id='.$user->id);
    }

    public function confirmOTP(Request $request)
    {
        if ($request->has('id')) {            
            $user = User::uuid($request->id);
            if($user->status == 'Aktif'){
                abort(404);
            }

            $sessionKey     = 'otp_timer_' . $user->id;
            $otpTimerEndsAt = session($sessionKey);
            $remainingTime  = $otpTimerEndsAt ? min(60, max(0, (is_object($otpTimerEndsAt) ? $otpTimerEndsAt->timestamp : $otpTimerEndsAt) - now()->timestamp)) : 0;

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

        $user->otp = $otp;
        $user->save();

        $sessionKey = 'otp_timer_' . $user->id;
        session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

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
        if ($user->otp == $request->otp) {
            $user->status                   = 'Aktif';
            $user->phone_number_verified_at = date('Y-m-d H:i:s');
            $user->otp                      = null;
            $user->save();

            $sessionKey = 'otp_timer_' . $user->id;
            session()->forget([$sessionKey, 'tmp_id']);
            
            return LoginController::putSessionLogin($user);
        } else {
            $message = 'Kode OTP tidak sesuai!';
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

        $message = '';

        $user = User::uuid($request->id);
        if ($user->phone_number != $request->new_phone_number) {
            $user->phone_number = getTextSanitation($request->new_phone_number);
            do {
                $otp = random_int(100000, 999999);
                $exist = User::where('otp', $otp)->exists();
            } while ($exist);
    
            $user->otp = $otp;
            $user->save();

            $sessionKey = 'otp_timer_' . $user->id;
            session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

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