<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use App\Services\Otp\EmailVerification;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use App\Services\Privacy\PendingRegistrationPurger;
use App\Services\Privacy\TermsConsent;
use App\Services\Privacy\UserDataEraser;
use Illuminate\Http\Exceptions\HttpResponseException;
use Storage, Session;

class RegisterController extends Controller
{
    public $isNotProduction;

    private const REGISTRATION_EXPIRED_MESSAGE = 'Pendaftaran Anda tidak diselesaikan dalam batas waktu sehingga datanya telah dihapus. Silakan mendaftar ulang.';

    // Set by pendingRegistration() when the registration of this session has just been erased as expired.
    private $registrationExpired = false;

    public function __construct()
    {
        $this->isNotProduction = isNotProduction();

        // Sending OTP is limited per participant and per IP, verification per IP
        // (see config/rate_limit.php). The other OTP routes carry the same
        // limiter in routes/web.php; `register` is declared by Auth::routes(), so
        // its limiter is attached here instead.
        $this->middleware('throttle:otp-send')->only(['register']);
    }

    /**
     * The registration in progress for this session, or null when there is none
     * (no session, deleted account, or an account that is no longer 'Pengajuan').
     * Stale session keys are cleared so the user is not sent back to a page that
     * no longer exists.
     */
    private function pendingRegistration()
    {
        $tmpId = session('tmp_id');
        if (empty($tmpId)) {
            return null;
        }

        try {
            $user = User::uuid($tmpId);
        } catch (ModelNotFoundException $e) {
            $this->forgetRegistrationSession($tmpId);
            return null;
        }

        if ($user->status !== 'Pengajuan') {
            $this->forgetRegistrationSession($tmpId);
            return null;
        }

        // Unfinished registrations are erased after the retention period, whether
        // or not the daily purge has run yet.
        if (app(PendingRegistrationPurger::class)->isExpired($user)) {
            app(UserDataEraser::class)->erase($user);
            $this->forgetRegistrationSession($tmpId);
            $this->registrationExpired = true;
            return null;
        }

        return $user;
    }

    /**
     * Same as pendingRegistration(), but aborts with 404 when there is nothing to
     * continue. Every endpoint that consumes or mutates a registration takes the
     * account from the session - never from the request - so one participant can
     * not act on another participant's registration.
     */
    private function pendingRegistrationOrFail()
    {
        $user = $this->pendingRegistration();
        if (!$user && $this->registrationExpired) {
            throw new HttpResponseException(redirect('register')->with('warning', self::REGISTRATION_EXPIRED_MESSAGE));
        }
        if (!$user) {
            abort(404);
        }

        return $user;
    }

    private function forgetRegistrationSession($userId = null)
    {
        session()->forget('tmp_id');
        if (!empty($userId)) {
            session()->forget('otp_timer_'.$userId);
        }
    }

    /**
     * Resume on the step that is actually unfinished - the email step once
     * the WhatsApp verification has happened, otherwise the WhatsApp step.
     */
    public static function resumeUrl(User $user): string
    {
        return empty($user->phone_number_verified_at)
            ? 'register/confirm_otp'
            : 'register/verify_email';
    }

    public function showRegistrationForm()
    {
        app(PendingRegistrationPurger::class)->scheduleDailyPurge();

        if ($user = $this->pendingRegistration()) {
            return redirect(static::resumeUrl($user))->with('warning', 'Pendaftaran anda belum selesai, mohon untuk diselesaikan!');
        }
        if ($this->registrationExpired) {
            session()->now('warning', self::REGISTRATION_EXPIRED_MESSAGE);
        }

        $data = [];
        $data['type_regis'] = ['Pelaku Usaha'=>'Pelaku Usaha','Pengawas'=>'Pengawas'];
        $data['type_regis_detail'] = getListPelakuUsaha();
        $data['is_not_production'] = $this->isNotProduction;

        return view('auth.register',compact('data'));
    }

    private function getEmployeeSiasnByNip($nip)
    {
        try {
            $auth = authenticateSiasn();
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
                CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
                CURLOPT_TIMEOUT => config('services.http.timeout'),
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

    /**
     * Shown when the email, WhatsApp number or NIK already belongs to a
     * registration that was never finished. Logging in with that account resumes
     * the verification steps (LoginController).
     */
    private const PENDING_REGISTRATION_HINT = 'Sudah pernah mendaftar tetapi belum selesai? Silakan <b>Login</b> dengan email/No WA dan password yang Anda buat saat mendaftar untuk melanjutkan verifikasi. Lupa password? Gunakan <b>Lupa Password</b>, kode reset dikirim ke No WA pendaftaran.';

    // Called before validation, so the raw input may be anything (e.g. email[]=):
    // only non-empty strings are compared.
    private function hasPendingRegistration($email, $phone = null, $nik = null): bool
    {
        $values = array_filter(['email' => $email, 'phone_number' => $phone, 'nik' => $nik], fn ($value) => is_string($value) && $value !== '');

        if ($values === []) {
            return false;
        }

        return User::where('status', 'Pengajuan')
            ->whereNull('deleted_at')
            ->where(function ($query) use ($values) {
                foreach ($values as $column => $value) {
                    $query->orWhere($column, (string) $value);
                }
            })
            ->exists();
    }

    public function register(Request $request)
    {
        $purger = app(PendingRegistrationPurger::class);
        $purger->scheduleDailyPurge();
        // An expired registration with the same data no longer exists: it must not
        // trip the unique rules or the "continue your registration" hint below.
        $purger->purgeExpiredMatching($request->only(['email', 'phone_number', 'nik']));

        // Data that matches an unfinished registration always fails the unique
        // rules below; tell the participant how to resume instead of re-registering.
        if ($this->hasPendingRegistration($request->input('email'), $request->input('phone_number'), $request->input('nik'))) {
            session()->flash('warning', self::PENDING_REGISTRATION_HINT);
        }

        $request->validate([
            'email' => 'required|email:rfc,filter|max:100|unique:users,email',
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
            'nip' => 'nullable|max:18',
            'terms' => 'accepted',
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
            'terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan dan Kebijakan Privasi!',
        ]);

        $name = getTextSanitation($request->name);
        $email = getTextSanitation($request->email);
        $companyName = getTextSanitation($request->company_name);
        $position = getTextSanitation($request->position);
        $nip = getTextSanitation($request->nip);

        if ($request->type === 'Pengawas') {
            if (!preg_match('/^[0-9]{18}$/', (string) $nip)) {
                return back()->with('failed', 'Untuk Pengawas, NIP wajib 18 digit angka.')->withInput(getSafeInput($request));
            }

            $employeeSiasn = $this->getEmployeeSiasnByNip($nip);
            if (($employeeSiasn['status'] ?? 'ERROR') !== 'OK') {
                return back()->with('failed', e($employeeSiasn['message'] ?? 'Data Pengawas pada SIASN tidak valid.'))->withInput(getSafeInput($request));
            }

            $employeeData = $employeeSiasn['data'] ?? [];
            if (empty($employeeData['name']) || empty($employeeData['position']) || empty($employeeData['email']) || empty($employeeData['work_unit_name'])) {
                return back()->with('failed', 'Data SIASN tidak lengkap. Mohon hubungi administrator.')->withInput(getSafeInput($request));
            }

            // This address receives OTP email later; reject anything that is
            // not a plain address (e.g. CR/LF header injection) from the source data.
            if (filter_var($employeeData['email'], FILTER_VALIDATE_EMAIL) === false) {
                return back()->with('failed', 'Email pada data SIASN tidak valid. Mohon hubungi administrator.')->withInput(getSafeInput($request));
            }

            $purger->purgeExpiredMatching(['email' => $employeeData['email']]);
            if (User::where('email', $employeeData['email'])->exists()) {
                if ($this->hasPendingRegistration($employeeData['email'])) {
                    session()->flash('warning', self::PENDING_REGISTRATION_HINT);
                }

                return back()->with('failed', 'Email SIASN sudah terdaftar didatabase, gunakan akun yang sudah terdaftar!')->withInput(getSafeInput($request));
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


        if (getOtpChannel() === null) {
            return back()->with('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.')->withInput(getSafeInput($request));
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
            return back()->with('failed', 'Tidak ada file surat penugasan yang diunggah!')->withInput(getSafeInput($request));
        }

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
        ]);

        // Validated above ('terms' => 'accepted'): the participant accepted the current version.
        TermsConsent::record($user, $request);

        $otp = app(OtpService::class)->issue($user, OtpService::PURPOSE_REGISTER_PHONE);

        session(['tmp_id' => $user->id]);
        $sessionKey = 'otp_timer_' . $user->id;
        session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

        $delivery = app(OtpSender::class)->sendCode($user->phone_number, OtpService::PURPOSE_REGISTER_PHONE, $otp, 'registrasi', $user->id);

        if (!$delivery['success']) {
            // The account stays 'Pengajuan' so the participant can resend; the code
            // that was never delivered is dropped.
            app(OtpService::class)->invalidate($user);

            return redirect('register/confirm_otp')->with('failed', 'Kode OTP gagal dikirim. Silakan tekan "Kirim Kode OTP Ulang".');
        }

        app(OtpService::class)->markResendCooldown($user, OtpService::PURPOSE_REGISTER_PHONE);

        return redirect('register/confirm_otp');
    }

    /**
     * Once the WhatsApp number is verified the WhatsApp step is done. Sending
     * a new WhatsApp code would only burn quota and overwrite the pending email
     * code (one OTP slot per user), so the participant goes to the email step.
     */
    private function redirectIfPhoneVerified(User $user)
    {
        if (!empty($user->phone_number_verified_at)) {
            return redirect('register/verify_email')->with('warning', 'Nomor WhatsApp Anda sudah terverifikasi. Silakan lanjutkan verifikasi email.');
        }

        return null;
    }

    public function confirmOTP(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();
        if ($redirect = $this->redirectIfPhoneVerified($user)) {
            return $redirect;
        }

        $sessionKey     = 'otp_timer_' . $user->id;
        $otpTimerEndsAt = session($sessionKey);
        $remainingTime  = $otpTimerEndsAt ? min(60, max(0, (is_object($otpTimerEndsAt) ? $otpTimerEndsAt->timestamp : $otpTimerEndsAt) - now()->timestamp)) : 0;

        return view('auth.register_confirm_otp', compact('user', 'remainingTime'));
    }

    public function changeNumber(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();

        return view('auth.register_change_number', compact('user'));
    }

    public function deleteUser(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();

        app(UserDataEraser::class)->erase($user);
        Session::flush();

        return redirect('/register')->with('success', 'Akun anda berhasil dihapus disistem!');
    }

    public function resendOTP(Request $request)
    {
        $user       = $this->pendingRegistrationOrFail();
        if ($redirect = $this->redirectIfPhoneVerified($user)) {
            return $redirect;
        }

        $otpService = app(OtpService::class);
        $purpose    = OtpService::PURPOSE_REGISTER_PHONE;

        if (getOtpChannel() === null) {
            return redirect('register/confirm_otp')->with('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.');
        }

        $waiting = $otpService->resendWaitingSeconds($user, $purpose);
        if ($waiting > 0) {
            return redirect('register/confirm_otp')->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode OTP baru.');
        }

        $otp = $otpService->issue($user, $purpose);

        $sessionKey = 'otp_timer_' . $user->id;
        session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

        $phone_number = $user->phone_number;
        $delivery     = app(OtpSender::class)->sendCode($phone_number, OtpService::PURPOSE_REGISTER_PHONE, $otp, 'registrasi', $user->id);

        if (!$delivery['success']) {
            $otpService->invalidate($user);

            return redirect('register/confirm_otp')->with('failed', 'Kode OTP gagal dikirim. Silakan coba beberapa saat lagi.');
        }

        $otpService->markResendCooldown($user, $purpose);

        return redirect('register/confirm_otp')->with('success', $this->otpSentMessage($delivery['channel'], $phone_number));
    }

    private function otpSentMessage($channel, $phoneNumber)
    {
        if ($channel === OtpSender::CHANNEL_NONE) {
            return 'Kode OTP belum dapat dikirim.';
        }

        return $channel === 'telegram'
            ? 'Kode OTP kamu berhasil dikirim ke Bot Telegram.'
            : 'Kode OTP kamu berhasil dikirim ke Nomor WhatsApp ('.e($phoneNumber).').';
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

        $user   = $this->pendingRegistrationOrFail();
        $result = app(OtpService::class)->verify($user, OtpService::PURPOSE_REGISTER_PHONE, $request->otp);

        if ($result === OtpService::RESULT_OK) {
            $user->phone_number_verified_at = date('Y-m-d H:i:s');
            $user->save();

            session()->forget('otp_timer_' . $user->id);

            // Langkah 2 registrasi: verifikasi email. Dilewati otomatis bila email
            // tidak tersedia atau kode tidak bisa dikirim (keputusan review), dan
            // email tetap bisa diverifikasi lewat pengingat setelah login.
            $verification = app(EmailVerification::class);
            if ($verification->isUsable($user)) {
                $delivery = $verification->send($user, 'registrasi');

                if ($delivery['success']) {
                    return redirect('register/verify_email')
                        ->with('success', 'Kode verifikasi telah dikirim ke email Anda. Masukkan kode tersebut untuk menyelesaikan pendaftaran.');
                }
            }

            return $this->completeRegistration($user);
        }

        return back()->with('failed', OtpService::failureMessage($result))->withInput(getSafeInput($request));
    }

    /**
     * The email step may only open after the WhatsApp verification has
     * succeeded, so an account can never skip proving the phone number - not even
     * when the email service is unavailable. Returns a redirect response to send
     * the participant back to the WhatsApp step, or null when the step is allowed.
     */
    private function requireVerifiedPhone(User $user)
    {
        if (empty($user->phone_number_verified_at)) {
            return redirect('register/confirm_otp')->with('warning', 'Silakan verifikasi nomor WhatsApp terlebih dahulu.');
        }

        return null;
    }

    /**
     * Langkah 2 registrasi: konfirmasi kode di email pemilik akun (purpose
     * verify_email). Sebelumnya nomor HP sudah terverifikasi.
     */
    public function verifyEmail(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }

        return view('auth.register_verify_email', compact('user'));
    }

    public function verifyEmailSendOtp(Request $request)
    {
        $user         = $this->pendingRegistrationOrFail();
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }

        $verification = app(EmailVerification::class);

        if (!$verification->isUsable($user)) {
            // Email tidak tersedia / sudah terverifikasi: langkah ini selesai.
            return $this->completeRegistration($user);
        }

        $waiting = $verification->waitingSeconds($user);
        if ($waiting > 0) {
            return redirect('register/verify_email')->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode baru.');
        }

        $delivery = $verification->send($user, 'registrasi');

        if (!$delivery['success']) {
            return $this->completeRegistration($user);
        }

        return redirect('register/verify_email')->with('success', 'Kode verifikasi telah dikirim ke email Anda.');
    }

    public function verifyEmailConfirm(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }

        $request->validate(['otp' => 'required'], ['required' => 'Wajib diisi!']);

        $result = app(EmailVerification::class)->confirm($user, $request->otp);

        if ($result === OtpService::RESULT_OK) {
            return $this->completeRegistration($user->fresh());
        }

        return back()->with('failed', OtpService::failureMessage($result))->withInput(getSafeInput($request));
    }

    /**
     * Only Pelaku Usaha may correct a mistyped email on the email step. The
     * email of a Pengawas comes from SIASN and must not be changed here.
     */
    private function canChangeEmail(User $user): bool
    {
        return $user->type === 'Pelaku Usaha';
    }

    public function changeEmail(Request $request)
    {
        $user = $this->pendingRegistrationOrFail();
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }
        if (!$this->canChangeEmail($user)) {
            abort(404);
        }

        return view('auth.register_change_email', compact('user'));
    }

    public function changeEmailSubmit(Request $request)
    {
        // Session and step checks come first, so an outsider cannot use the unique
        // rule below to probe which email addresses are registered.
        $user = $this->pendingRegistrationOrFail();
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }
        if (!$this->canChangeEmail($user)) {
            abort(404);
        }

        $request->validate([
            'new_email'            => 'required|email:rfc,filter|max:100|unique:users,email',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'required'                      => 'Wajib diisi!',
            'new_email.email'               => 'Format email tidak valid!',
            'new_email.max'                 => 'Email maksimal 100 karakter!',
            'new_email.unique'              => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
            'g-recaptcha-response.required' => 'Wajib dikonfirmasi!',
            'g-recaptcha-response.captcha'  => 'Konfirmasi reCAPTCHA gagal atau kedaluwarsa. Mohon coba lagi.',
        ]);

        $verification = app(EmailVerification::class);

        // Same cooldown as "Kirim Kode Verifikasi Ulang": changing the email
        // must not become a way around it.
        $waiting = $verification->waitingSeconds($user);
        if ($waiting > 0) {
            return back()->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode baru.')->withInput(getSafeInput($request));
        }

        $oldEmail = $user->email;

        $user->email = getTextSanitation($request->new_email);
        $user->email_verified_at = null;
        $user->save();

        // A code sent to the old address must not verify the new one.
        if ($user->otp_purpose === OtpService::PURPOSE_VERIFY_EMAIL) {
            app(OtpService::class)->invalidate($user);
        }

        addToLog('Email pendaftaran diubah', $user->id);

        if (!$verification->isUsable($user)) {
            return $this->completeRegistration($user);
        }

        $delivery = $verification->send($user, 'registrasi');

        if (!$delivery['success']) {
            return $this->completeRegistration($user);
        }

        return redirect('register/verify_email')->with('success', 'Email berhasil diubah. Kode verifikasi telah dikirim ke email baru Anda.');
    }

    /**
     * Registrasi selesai: akun Aktif dan pemilik langsung login.
     */
    private function completeRegistration(User $user)
    {
        if ($guard = $this->requireVerifiedPhone($user)) {
            return $guard;
        }

        $user->status = 'Aktif';
        $user->save();

        $this->forgetRegistrationSession($user->id);

        return LoginController::putSessionLogin($user);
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

        $user = $this->pendingRegistrationOrFail();

        if ($user->phone_number == $request->new_phone_number) {
            return back()->with('failed', 'Nomor yang Anda masukkan sama dengan nomor sebelumnya. Mohon masukkan nomor yang berbeda.')->withInput(getSafeInput($request));
        }

        if (getOtpChannel() === null) {
            return back()->with('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.')->withInput(getSafeInput($request));
        }

        $otpService = app(OtpService::class);
        $purpose    = OtpService::PURPOSE_REGISTER_PHONE;

        $waiting = $otpService->resendWaitingSeconds($user, $purpose);
        if ($waiting > 0) {
            return back()->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode OTP baru.')->withInput(getSafeInput($request));
        }

        $user->phone_number = getTextSanitation($request->new_phone_number);
        // The new number has proven nothing yet, so the verification stamp
        // of the old number must not carry over.
        $user->phone_number_verified_at = null;
        $user->save();

        $otp = $otpService->issue($user, $purpose);

        $sessionKey = 'otp_timer_' . $user->id;
        session([$sessionKey => now()->addMinutes(1)->getTimestamp()]);

        $phone_number = $user->phone_number;
        // Satu slot OTP registrasi, tetapi teksnya menjelaskan bahwa ini untuk ganti nomor.
        $delivery     = app(OtpSender::class)->sendCode($phone_number, OtpService::PURPOSE_CHANGE_PHONE, $otp, 'registrasi', $user->id);

        if (!$delivery['success']) {
            $otpService->invalidate($user);

            return back()->with('failed', 'Kode OTP gagal dikirim. Silakan coba beberapa saat lagi.')->withInput(getSafeInput($request));
        }

        $otpService->markResendCooldown($user, $purpose);

        return redirect('register/confirm_otp')->with('success', $this->otpSentMessage($delivery['channel'], $phone_number));
    }

    public function registerSuccessfully(Request $request)
    {
        return view('auth.register_success');
    }
}
