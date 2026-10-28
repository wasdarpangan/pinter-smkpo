<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\Visitor;
use App\Jobs\SendOtpMessage;
use App\Services\Otp\EmailVerification;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use DB, Storage;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
        visitor()->visit();
    }

    public function dashboard(Request $request)
    {
        $data['total_course'] = Course::whereNull('deleted_at')->whereNotNull('published_at')->whereNull('course_id')->count();
        $data['total_certificate'] = CourseUser::whereNull('deleted_at')->whereNotNull('certificate_number')->count();
        $data['total_course_new'] = Course::whereRaw("deleted_at is null and course_id is null and DATE_PART('day', now()::timestamp - created_at::timestamp)<=3")->whereNotNull('published_at')->count();
        $data['total_mycourse'] = CourseUser::whereNull('deleted_at')
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->where('user_id', session('id'))->count();
        $data['total_mycourse_new'] = CourseUser::whereRaw("deleted_at is null and user_id=? and DATE_PART('day', now()::timestamp - created_at::timestamp)<=3", [session('id')])
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->count();
        $data['best_people_now'] = CourseUser::whereRaw("deleted_at is null and DATE_PART('day', now()::timestamp - feedback_at::timestamp) = 0")
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at')->orderBy('score_post','desc')->limit(5)->get();
        $data['best_people_weekly'] = CourseUser::whereRaw("deleted_at is null and DATE_PART('day', now()::timestamp - feedback_at::timestamp) <=7")
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at')->orderBy('score_post','desc')->limit(5)->get();
        $data['best_people_month'] = CourseUser::whereRaw("deleted_at is null and to_char(feedback_at,'YYYY-MM')='".date('Y-m')."'")
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at')->orderBy('score_post','desc')->limit(5)->get();
        // dd(session()->all());
        if(isAdmin()){
            $year_filter = $request->year ?? 'All';
            $yearQuery = DB::table('courses')->whereNull('deleted_at')->whereNull('course_id')->whereNotNull('published_at');
            if ($year_filter !== 'All') {
                $yearQuery->whereRaw("to_char(created_at,'YYYY') = ?", [$year_filter]);
            }
            $year = CourseUser::whereNull('deleted_at')->selectRaw("to_char(created_at,'YYYY') as year")->groupByRaw('to_char(created_at,\'YYYY\')')->orderByRaw('to_char(created_at,\'YYYY\') asc')->pluck('year')->toArray();
            $year[] = 'All';
            $month = listMonth();
            $data['popular_course'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and c.published_at is not null".($year_filter !== 'All' ? " and to_char(c.created_at,'YYYY') = ?" : ""), $year_filter !== 'All' ? [(string) $year_filter] : [])
                        ->selectRaw("c.id, c.title, c.description, c.image, r.label as category")
                        ->groupByRaw("c.id, c.title, c.description, c.image, category")
                        ->orderBy('c.created_at', 'desc')
                        ->limit(6)
                        ->get();
            $data['user_course'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->leftJoin('users as u', 'u.id', '=', 'cu.user_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and c.published_at is not null")
                        ->selectRaw("u.id, u.name, u.position,u.profile_photo_path")
                        ->groupByRaw("u.id, u.name, u.position,u.profile_photo_path")
                        ->limit(6)
                        ->get();
            $data['visit_now'] = DB::table('visits as v')      
                        ->whereRaw("to_char(v.created_at,'YYYY-MM-DD')='".date('Y-m-d')."' ")                  
                        ->selectRaw("to_char(v.created_at,'YYYY-MM-DD') as now")
                        ->groupByRaw('to_char(v.created_at,\'YYYY-MM-DD\')')                   
                        ->count();
            $data['visit_month'] = DB::table('visits as v')      
                        ->whereRaw("to_char(v.created_at,'YYYY-MM')='".date('Y-m')."' ")                  
                        ->selectRaw("to_char(v.created_at,'YYYY-MM') as now")
                        ->groupByRaw('to_char(v.created_at,\'YYYY-MM\')')                   
                        ->count();
            $data['all_course'] = Course::whereNull('deleted_at')->whereNotNull('published_at')->whereNull('course_id')->get();
            $data['visit_all'] = $data['visit_all'] = DB::table('visits as v')->count();;

            $data['total_user'] = User::whereNull('deleted_at')->where('status','Aktif')->count();

            return view('dashboard_admin',compact('data','year','year_filter'));
        }else{
            $data['last_course'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and c.published_at is not null and cu.user_id=?", [session('id')])
                        ->selectRaw("cu.id,c.id as c_id, c.title, c.description, c.image, cu.created_at, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->limit(5)
                        ->get();
            $data['new_course'] = DB::table('courses as c')->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("c.deleted_at is null and c.course_id is null and c.published_at is not null")
                        ->selectRaw("c.*, r.label as category")
                        ->orderBy('c.order')
                        ->limit(3)
                        ->get();

            $data['feeback'] = CourseUser::whereRaw("deleted_at is null and status='Feedback' and user_id=?",[session('id')])->whereNull('feedback_at')->orderBy('updated_at','asc')->first();
            
            return view('dashboard',compact('data'));
        }
    }

    public function profile(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['update', 'update_password']);
        switch ($action) {
            case 'index':
                $user = User::findOrFail(session('id'));
                // $data['total_mycourse'] = CourseUser::whereNull('deleted_at')->where('user_id', session('id'))->count();
                $data['total_mycourse'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and cu.course_user_id is null and cu.user_id=?", [session('id')])
                        ->count();
                $data['total_mycourse_detail'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and c.published_at is not null and cu.user_id=?", [session('id')])
                        ->selectRaw("cu.id, c.title, c.description, c.image, cu.created_at, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->get();
                $certificates = CourseUser::with(['course'])->whereNull('deleted_at')->where('user_id', session('id'))->where('certificate', true)->orderBy('created_at', 'desc')->get();
                return view('modules.general.profile.'.$action,compact('user','data','certificates'));
                break;

            case 'update':
                $user = User::findOrFail(session('id'));
                $request->validate([
                    'name' => 'required|max:255',
                    'email'=>'required|email:rfc,filter|unique:users,email,'.$user->id,
                    'nik' => 'required|numeric|digits:16|unique:users,nik,'.$user->id,
                    'phone_number' => 'required|min:10|max:14|unique:users,phone_number,'.$user->id,
                    'address' => 'required|max:255',
                    'company_name' => 'required|max:255',
                    'profile_photo_path'=>'mimes:jpg,jpeg,png|max:300',
                    'position' => 'required|max:350',
                ],[
                    'required'=>'Wajib diisi!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'nik.unique' => 'NIK sudah terdaftar didatabase!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                ]);

                $phoneNumberChangeRequested = false;
                if ($user->phone_number != getTextSanitation($request->phone_number)) {
                    // Nomor HP hanya berubah lewat verifikasi OTP: field lain tetap
                    // disimpan, nomor lama dibiarkan, dan user diberi tahu.
                    $phoneNumberChangeRequested = true;
                }
                
                if ($user->email != $request->email) {
                    $user->email_verified_at = null;
                }
                $user->name = getTextSanitation($request->name);
                $user->email = $request->email;
                $user->nik = getTextSanitation($request->nik);
                $user->address = getTextSanitation($request->address);
                $user->company_name = getTextSanitation($request->company_name);
                $user->position = getTextSanitation($request->position);

                if ($request->hasFile('profile_photo_path')) {
                    // check byte
                    $byte = magicBytes($request->file('profile_photo_path')->getRealPath());

                    if(empty($byte)){
                        return redirect('profile/index')->with('warning','Mohon menggunakan file yang benar!');
                        break;
                    }

                    if ($user->profile_photo_path) {
                        $filepath = 'profile/'.$user->profile_photo_path;
                        $file_exist = Storage::exists($filepath);
                        if ($file_exist) {
                            Storage::delete($filepath);
                        }  
                    }

                    $uploaded = $request->file('profile_photo_path');
                    $extension = $uploaded->getClientOriginalExtension();
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $destinationPath = 'profile/'.$filename;

                    Storage::put($destinationPath,file_get_contents($request->file('profile_photo_path')->getRealPath()));

                    $user->profile_photo_path = $filename;

                    session(['profile_photo_path'=>$filename]);
                }

                $user->save();

                session(['nip'=>$user->nip]);
                session(['name'=>$user->name]);
                session(['email'=>$user->email]);
                session(['position'=>$user->position]);

                if (!empty($phoneNumberChangeRequested)) {
                    return redirect('profile/index')->with('warning','Data profil Anda berhasil diperbarui, tetapi nomor HP tidak diubah. Perubahan nomor HP memerlukan verifikasi OTP di halaman <b>Ubah Nomor HP</b>.');
                }

                return redirect('profile/index')->with('success','Data profil Anda berhasil diperbarui.');
                break;

            case 'edit':
                $user = User::findOrFail(session('id'));

                return view('modules.general.profile.'.$action,compact('user'));
                break;

            case 'password':
                $user = User::findOrFail(session('id'));

                return view('modules.general.profile.'.$action,compact('user'));
                break;

            case 'change_phone':
                $user = User::findOrFail(session('id'));

                return view('modules.general.profile.change_phone', compact('user'));
                break;

            case 'verify_email':
                $user = User::findOrFail(session('id'));

                return view('modules.general.profile.verify_email', compact('user'));
                break;

            case 'update_password':
                Validator::extend('passcheck',function ($attribute,$value,$parameters) {
                    return Hash::check($value,$parameters[0]);
                });

                Validator::extend('nopasscheck',function ($attribute,$value,$parameters) {
                    return !Hash::check($value,$parameters[0]);
                });

                $user = User::findOrFail(session('id'));

                $request->validate([
                    'password'=>'required|passcheck:'.$user->password,
                    'new_password' => [
                        'required',
                        'string',
                        'nopasscheck:'.$user->password,
                        'min:8',              // must be at least 8 characters in length
                        'regex:/[a-z]/',      // must contain at least one lowercase letter
                        'regex:/[A-Z]/',      // must contain at least one uppercase letter
                        'regex:/[0-9]/',      // must contain at least one digit
                        'regex:/[@$!%*#?&]/', // must contain a special character
                    ],
                    'new_password_confirmation' => 'required|same:new_password',
                ],[
                    'password.passcheck'=>'Password lama tidak sesuai!',
                    'new_password.nopasscheck'=>'Password Baru tidak boleh sesuai dengan password lama!',
                    'new_password.min' => 'Password baru minimal 8 karakter!',
                    'new_password.regex' => 'Password baru minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!',
                ]);

                $user->password = Hash::make($request->new_password);
                $user->save();
                return redirect('profile/index')->with('success','Password Anda berhasil diperbarui.');
                break;
            
            default:
                abort(404);
                break;
        }
    }

    /**
     * Send a verification code to the logged-in user's email address. Used by
     * the non-blocking reminder for accounts whose email is not verified yet.
     */
    public function verifyEmailSendOtp(Request $request)
    {
        $user         = User::findOrFail(session('id'));
        $verification = app(EmailVerification::class);

        if (!empty($user->email_verified_at)) {
            return redirect('profile/verify_email')->with('failed', 'Email Anda sudah terverifikasi.');
        }

        $waiting = $verification->waitingSeconds($user);
        if ($waiting > 0) {
            return redirect('profile/verify_email')->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode baru.');
        }

        $delivery = $verification->send($user, 'verifikasi email');

        if (!$delivery['success']) {
            return redirect('profile/verify_email')->with('failed', 'Kode verifikasi gagal dikirim. Pastikan layanan email tersedia, lalu coba lagi.');
        }

        return redirect('profile/verify_email')->with('success', 'Kode verifikasi telah dikirim ke email Anda.');
    }

    public function verifyEmailConfirm(Request $request)
    {
        $user = User::findOrFail(session('id'));

        $request->validate(['otp' => 'required'], ['required' => 'Wajib diisi!']);

        $result = app(EmailVerification::class)->confirm($user, $request->otp);

        if ($result !== OtpService::RESULT_OK) {
            return back()->with('failed', OtpService::failureMessage($result));
        }

        return redirect('profile/verify_email')->with('success', 'Email Anda berhasil diverifikasi.');
    }

    /**
     * Changing the phone number, step 1: re-authenticate with the current password and send an OTP to
     * the new phone number. The new number is only kept in the session until the
     * code is verified - the profile is not touched yet.
     */
    public function changePhoneSendOtp(Request $request)
    {
        $user = User::findOrFail(session('id'));

        $request->validate([
            'password' => 'required',
            'new_phone_number' => 'required|min:10|max:14|unique:users,phone_number',
        ], [
            'required' => 'Wajib diisi!',
            'new_phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
        ]);

        if (!Hash::check($request->password, $user->password)) {
            return back()->with('failed', 'Kata sandi tidak sesuai!')->withInput($request->except(['password']));
        }

        if (getOtpChannel() === null) {
            return back()->with('failed', 'Channel pengiriman OTP belum dikonfigurasi. Hubungi administrator.');
        }

        $otpService     = app(OtpService::class);
        $purpose        = OtpService::PURPOSE_CHANGE_PHONE;
        $newPhoneNumber = getTextSanitation($request->new_phone_number);

        $waiting = $otpService->resendWaitingSeconds($user, $purpose);
        if ($waiting > 0) {
            return back()->with('failed', 'Mohon tunggu '.$waiting.' detik sebelum meminta kode OTP baru.');
        }

        $otp = $otpService->issue($user, $purpose);
        session(['change_phone_pending' => $newPhoneNumber]);

        $delivery = app(OtpSender::class)->sendCode($newPhoneNumber, OtpService::PURPOSE_CHANGE_PHONE, $otp, 'ganti nomor', $user->id);

        if (!$delivery['success']) {
            $otpService->invalidate($user);
            session()->forget('change_phone_pending');

            return back()->with('failed', 'Kode OTP gagal dikirim. Silakan coba beberapa saat lagi.');
        }

        $otpService->markResendCooldown($user, $purpose);

        return back()->with('success', 'Kode OTP telah dikirim ke nomor baru. Masukkan kode tersebut untuk menyelesaikan perubahan nomor.');
    }

    /**
     * Changing the phone number, step 2: verify the code sent to the new number, then move the number
     * over, mark it verified again and notify the old number.
     */
    public function changePhoneVerify(Request $request)
    {
        $user = User::findOrFail(session('id'));

        $request->validate(['otp' => 'required'], ['required' => 'Wajib diisi!']);

        $newPhoneNumber = session('change_phone_pending');
        if (empty($newPhoneNumber)) {
            return back()->with('failed', 'Tidak ada permintaan ubah nomor HP yang sedang berjalan. Silakan ulangi dari awal.');
        }

        $result = app(OtpService::class)->verify($user, OtpService::PURPOSE_CHANGE_PHONE, $request->otp);
        if ($result !== OtpService::RESULT_OK) {
            return back()->with('failed', OtpService::failureMessage($result));
        }

        if (User::where('phone_number', $newPhoneNumber)->where('id', '!=', $user->id)->exists()) {
            session()->forget('change_phone_pending');

            return back()->with('failed', 'Nomor tersebut sudah terdaftar. Silakan ulangi dengan nomor lain.');
        }

        $oldPhoneNumber = $user->phone_number;
        $user->phone_number = $newPhoneNumber;
        $user->phone_number_verified_at = date('Y-m-d H:i:s');
        $user->save();
        session()->forget('change_phone_pending');

        addToLog('Nomor HP diubah dan diverifikasi kembali', $user->id);

        // Notification only: a failed notification must never undo the change.
        // Notifikasi tanpa kode tidak ditampilkan hasilnya ke user, jadi
        // boleh lewat queue (dengan sync perilaku tetap sama).
        dispatch(SendOtpMessage::withNotice(
            $oldPhoneNumber,
            'phone_changed',
            [':phone' => maskPhoneNumber($newPhoneNumber)],
            'ganti nomor',
            $user->id
        ));

        // Notifikasi yang sama ke email pemilik akun, hanya bila email sudah
        // terverifikasi (ketersediaan channel email dicek lagi saat job berjalan).
        if (!empty($user->email_verified_at)) {
            dispatch(SendOtpMessage::withEmailNotice(
                'phone_changed',
                [':phone' => maskPhoneNumber($newPhoneNumber)],
                'ganti nomor',
                $user->id
            ));
        }

        return redirect('profile/index')->with('success', 'Nomor HP Anda berhasil diperbarui dan terverifikasi.');
    }

    public function general(Request $request, $action=null)
    {
        switch ($action) {
            case 'switch-year':
                session(['year'=>$request->year]);
                return response()->json(['status'=>'OK']);
                break;

            case 'switch-month':
                session(['month'=>$request->month]);
                return response()->json(['status'=>'OK','message'=>'Data berhasil diubah menjadi bulan <b>'.getIndonesianMonth($request->month).'</b>.']);
                break;

            case 'switch-unit':
                $unit = Unit::where('code',$request->code)->firstOrFail();
                session(['active_unit_code'=>$request->code]);
                return response()->json(['status'=>'OK','message'=>'Data berhasil dialihkan ke Unit Kerja <b>'.$unit->name.'</b>.']);
                break;

            case 'dashboard-export':
                // code...
                break;
            
            default:
                abort(404);
                break;
        }
    }
}