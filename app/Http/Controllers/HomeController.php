<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\CourseUserComment;
use App\Models\Visitor;
use App\Jobs\SendOtpMessage;
use App\Services\Otp\EmailVerification;
use App\Services\Otp\OtpSender;
use App\Services\Otp\OtpService;
use App\Services\Dashboard\DashboardStatistics;
use App\Services\Learning\LearningGate;
use App\Services\Upload\PrivateUploadFile;
use App\Services\Security\PasswordExpiry;
use DB, Storage;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
        visitor()->visit();
    }

    public function dashboard(Request $request, DashboardStatistics $statistics)
    {
        $data['total_course'] = Course::whereNull('deleted_at')->whereNotNull('published_at')->whereNull('course_id')->count();
        $data['total_certificate'] = CourseUser::whereNull('deleted_at')->whereNotNull('certificate_number')->count();
        $data['total_course_new'] = Course::whereRaw("deleted_at is null and course_id is null and DATE_PART('day', now()::timestamp - created_at::timestamp)<=3")->whereNotNull('published_at')->count();
        // Same rule as the mycourse/index list: main enrolments only (a "Many" enrolment
        // also has one course_users row per sub-course), course not deleted. Courses that
        // were unpublished after enrolment still count: the participant can finish them.
        $data['total_mycourse'] = CourseUser::whereNull('deleted_at')
                                    ->whereNull('course_user_id')
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at');
                                    })->where('user_id', session('id'))->count();
        $data['total_mycourse_new'] = CourseUser::whereRaw("deleted_at is null and course_user_id is null and user_id=? and DATE_PART('day', now()::timestamp - created_at::timestamp)<=3", [session('id')])
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at');
                                    })->count();
        // Same selection as before (feedback given in the period, course published and
        // not deleted); only the order changed, see bestPeopleOrder().
        $data['best_people_now'] = $this->bestPeopleOrder(CourseUser::whereRaw("deleted_at is null and DATE_PART('day', now()::timestamp - feedback_at::timestamp) = 0")
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at'))->limit(5)->get();
        $data['best_people_weekly'] = $this->bestPeopleOrder(CourseUser::whereRaw("deleted_at is null and DATE_PART('day', now()::timestamp - feedback_at::timestamp) <=7")
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at'))->limit(5)->get();
        $data['best_people_month'] = $this->bestPeopleOrder(CourseUser::whereRaw("deleted_at is null and to_char(feedback_at,'YYYY-MM') = ?", [date('Y-m')])
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->whereNotNull('feedback_at'))->limit(5)->get();
        // dd(session()->all());
        if(isAdmin()){
            $year_filter = is_string($request->year) && $request->year !== '' ? $request->year : 'All';
            // Year filter = creation year of the course; the options come from the same column.
            $year = $statistics->courseYears();
            $year[] = 'All';
            // Sorted by number of participants / courses followed (main enrolments only).
            $data['popular_course'] = $statistics->popularCourses($year_filter, 5);
            $data['user_course'] = $statistics->popularUsers(5);
            $data['visit_now'] = DB::table('visits as v')->whereRaw("to_char(v.created_at,'YYYY-MM-DD') = ?", [date('Y-m-d')])->count();
            $data['visit_month'] = DB::table('visits as v')->whereRaw("to_char(v.created_at,'YYYY-MM') = ?", [date('Y-m')])->count();
            $data['all_course'] = $statistics->effectivenessCourses($year_filter);
            $data['visit_all'] = DB::table('visits as v')->count();

            $data['total_user'] = User::whereNull('deleted_at')->where('status','Aktif')->count();

            return view('dashboard_admin',compact('data','year','year_filter'));
        }else{
            // Main enrolments only (sub-course rows belong to their parent).
            $data['last_course'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and c.published_at is not null and cu.course_user_id is null and cu.user_id=?", [session('id')])
                        ->selectRaw("cu.id,c.id as c_id, c.title, c.description, c.image, cu.created_at, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->limit(3)
                        ->get();
            // Real progress from course_user_contents.is_done, the same numbers as the learning page.
            $gate = app(LearningGate::class);
            $enrolments = CourseUser::with('course')->whereIn('id', $data['last_course']->pluck('id'))->get()->keyBy('id');
            $data['progress'] = [];
            foreach ($data['last_course'] as $item) {
                if ($enrolments->has($item->id)) {
                    $data['progress'][$item->id] = $gate->progress($enrolments[$item->id]);
                }
            }
            $data['new_course'] = DB::table('courses as c')->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("c.deleted_at is null and c.course_id is null and c.published_at is not null")
                        ->selectRaw("c.*, r.label as category")
                        ->orderBy('c.order')
                        ->limit(3)
                        ->get();

            $data['total_my_certificate'] = CourseUser::whereNull('deleted_at')
                                    ->where('user_id', session('id'))
                                    ->whereNotNull('certificate_number')
                                    ->whereHas('course', function ($query) {
                                        return $query->whereNull('deleted_at')->whereNotNull('published_at');
                                    })->count();
            $data['total_review'] = userCourse(session('id'), 'review');
            $data['phone_verified'] = User::whereKey(session('id'))->whereNotNull('phone_number_verified_at')->exists();

            $feedbackPending = CourseUser::whereRaw("deleted_at is null and status='Feedback' and user_id=?",[session('id')])->whereNull('feedback_at');
            $data['feedback_count'] = (clone $feedbackPending)->count();
            $data['feeback'] = $feedbackPending->orderBy('updated_at','asc')->first();
            
            return view('dashboard',compact('data'));
        }
    }

    public function profile(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['update', 'update_password']);
        switch ($action) {
            case 'index':
                $user = User::findOrFail(session('id'));
                // Main enrolments in not deleted courses (published or not), the same rule as
                // mycourse/index and "Pembelajaran saya" on the dashboard; the header count is
                // the number of items in the list.
                $data['total_mycourse_detail'] = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and cu.course_user_id is null and cu.user_id=?", [session('id')])
                        ->selectRaw("cu.id, c.id as c_id, c.title, c.description, c.image, c.published_at, cu.created_at, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->get();
                $data['total_mycourse'] = $data['total_mycourse_detail']->count();
                $certificates = CourseUser::with(['course'])->whereNull('deleted_at')->where('user_id', session('id'))->where('certificate', true)->orderBy('created_at', 'desc')->get();
                // Display only (profile cards): the participant's own reviews (feedback given on a
                // main enrolment) and own comments, both in courses that are not deleted.
                $activeCourse = fn ($query) => $query->whereNull('deleted_at');
                $data['total_review'] = CourseUser::whereNull('deleted_at')->whereNull('course_user_id')->where('user_id', session('id'))
                        ->whereNotNull('feedback')->whereHas('course', $activeCourse)->count();
                $data['total_comment'] = CourseUserComment::whereNull('deleted_at')->where('user_id', session('id'))
                        ->whereHas('course', $activeCourse)->count();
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
                    'profile_photo_path' => uploadPolicy()->rules('profile_photo', false),
                    'position' => 'required|max:350',
                ],[
                    'required'=>'Wajib diisi!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'nik.unique' => 'NIK sudah terdaftar didatabase!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                ] + uploadPolicy()->messages('profile_photo_path', 'profile_photo'));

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

                // The old photo is only deleted once the new file and the user are
                // saved; on failure the new file is removed and the error is raised as before.
                $files = app(PrivateUploadFile::class);
                $newPhotoPath = null;
                $oldPhotoPath = null;
                try {
                    if ($request->hasFile('profile_photo_path')) {
                        // Signature, size and script checks are done by the validation rules (AllowedUpload).

                        // Private disk, served by PrivateFileController (login required).
                        $uploaded = $request->file('profile_photo_path');
                        $extension = $uploaded->getClientOriginalExtension();
                        $filename = Str::uuid()->toString().'.'.$extension;

                        $newPhotoPath = $files->storeOrFail(PrivateUploadFile::PROFILE, $uploaded, $filename);

                        $oldPhotoPath = $files->profilePath($user->profile_photo_path);
                        $user->profile_photo_path = $filename;
                    }

                    $user->save();
                } catch (\Throwable $e) {
                    discardStoredFile($newPhotoPath, [$files, 'delete']);
                    throw $e;
                }

                if ($newPhotoPath !== null) {
                    session(['profile_photo_path'=>$user->profile_photo_path]);
                    if ($oldPhotoPath !== $newPhotoPath) {
                        discardStoredFile($oldPhotoPath, [$files, 'delete']);
                    }
                }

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
                $expiry = app(PasswordExpiry::class);
                // Forced mode (AuthSession sends every page here) is shown only to the
                // account owner, not to an admin "logged in as" the user.
                $impersonating = session()->has('admin_id') && session()->has('impersonation_token');
                $forcedReason = $impersonating ? null : $expiry->reason($user);
                $expiryMonths = $expiry->months();

                return view('modules.general.profile.'.$action,compact('user', 'forcedReason', 'expiryMonths'));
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
                    'new_password.regex' => 'Password baru minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &)!',
                ]);

                $user->password = Hash::make($request->new_password);
                // Changed by an admin "logged in as" the user: the owner does not know
                // it, so it must be changed at the next own login.
                if (session()->has('admin_id') && session()->has('impersonation_token')) {
                    PasswordExpiry::markSetByAdmin($user);
                } else {
                    PasswordExpiry::markChangedByUser($user);
                }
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

    /**
     * Leaderboard order: rows with a post-test score first, highest score first.
     * Rows without a score (PostgreSQL puts NULL first on DESC) come after them.
     * Equal scores: earliest feedback first, then the row id, so the order is stable.
     */
    private function bestPeopleOrder($query)
    {
        return $query->orderByRaw('CASE WHEN score_post IS NULL THEN 1 ELSE 0 END')
                     ->orderBy('score_post', 'desc')
                     ->orderBy('feedback_at', 'asc')
                     ->orderBy('id', 'asc');
    }
}
