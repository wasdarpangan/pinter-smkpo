<?php

use Illuminate\Support\Facades\Route;

Auth::routes(['verify' => true]);

// Public landing page; the login form itself lives at /login.
Route::get('/', [App\Http\Controllers\LandingController::class, 'index'])->name('landing')->middleware('throttle:landing');
Route::get('login', [App\Http\Controllers\Auth\LoginController::class, 'loginForm'])->name('login');
Route::post('login', [App\Http\Controllers\Auth\LoginController::class, 'loginProcess'])->name('login');
Route::get('logout', [App\Http\Controllers\Auth\LoginController::class, 'logout']);
// Syarat & Ketentuan / Kebijakan Privasi: halaman publik, dan persetujuan wajib setelah login (AuthSession).
Route::get('syarat-ketentuan', [App\Http\Controllers\LegalController::class, 'terms']);
Route::get('kebijakan-privasi', [App\Http\Controllers\LegalController::class, 'privacy']);
Route::get('persetujuan-syarat-ketentuan', [App\Http\Controllers\LegalController::class, 'consentForm']);
Route::post('persetujuan-syarat-ketentuan', [App\Http\Controllers\LegalController::class, 'consentAccept']);
Route::get('auth/loginass', [App\Http\Controllers\Auth\LoginController::class, 'loginAss']);
// Registration endpoints act on the unfinished registration of *this* session (see
// RegisterController::pendingRegistration); no account id travels in the request,
// and accounts that are no longer 'Pengajuan' answer 404. Delete is POST so it
// carries a CSRF token.
Route::get('register/confirm_otp', [App\Http\Controllers\Auth\RegisterController::class, 'confirmOTP']);
Route::get('register/change_number', [App\Http\Controllers\Auth\RegisterController::class, 'changeNumber']);
Route::post('register/delete', [App\Http\Controllers\Auth\RegisterController::class, 'deleteUser']);
Route::post('register/resend_otp', [App\Http\Controllers\Auth\RegisterController::class, 'resendOTP'])->middleware('throttle:otp-send');
Route::post('register/verification', [App\Http\Controllers\Auth\RegisterController::class, 'verificationRegistration'])->middleware('throttle:otp-verify');
Route::post('register/change_number_whatsapp', [App\Http\Controllers\Auth\RegisterController::class, 'changeNumberWhatsapp'])->middleware('throttle:otp-send');
// Langkah 2 registrasi: verifikasi email pemilik akun (dilewati bila email tidak tersedia).
Route::get('register/verify_email', [App\Http\Controllers\Auth\RegisterController::class, 'verifyEmail']);
Route::post('register/verify_email/send_otp', [App\Http\Controllers\Auth\RegisterController::class, 'verifyEmailSendOtp'])->middleware('throttle:otp-send');
Route::post('register/verify_email/verify', [App\Http\Controllers\Auth\RegisterController::class, 'verifyEmailConfirm'])->middleware('throttle:otp-verify');
Route::get('register/change_email', [App\Http\Controllers\Auth\RegisterController::class, 'changeEmail']);
Route::post('register/change_email', [App\Http\Controllers\Auth\RegisterController::class, 'changeEmailSubmit'])->middleware('throttle:otp-send');
Route::get('register-successfully', [App\Http\Controllers\Auth\RegisterController::class, 'registerSuccessfully']);
Route::post('password/send_otp', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendOTP'])->middleware('throttle:otp-send');
Route::post('password/send_otp_email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendOtpEmail'])->middleware('throttle:otp-send');
Route::get('password/confirm_otp', [App\Http\Controllers\Auth\ResetPasswordController::class, 'confirmOTP']);
Route::post('password/update_otp', [App\Http\Controllers\Auth\ResetPasswordController::class, 'updatePassword'])->middleware('throttle:otp-verify');
// Registration lookups backed by external services: limited per IP (config/rate_limit.php).
Route::post('get/whatsapp', [App\Http\Controllers\ApiController::class, 'getWhatsapp'])->middleware('throttle:whatsapp-check');
Route::post('get/employee', [App\Http\Controllers\ApiController::class, 'getEmployee'])->middleware('throttle:siasn-lookup');
// WhatsApp indicator in the header: logged-in users only, returns just {connected: bool}.
Route::get('get/device-wa', [App\Http\Controllers\ApiController::class, 'getDeviceStatus'])->middleware('auth-session');
// File sharing routes — require authentication; auth-session applies the same
// account status and Syarat & Ketentuan checks as the rest of the application.
Route::middleware(['auth', 'auth-session'])->group(function () {
    Route::get('file-sharing-pinter-smpko', [App\Http\Controllers\FileSmkpoController::class, 'index'])->name('indexSmkpo');
    Route::get('file-sharing-pinter-smpko/download/{id}', [App\Http\Controllers\FileSmkpoController::class, 'download'])->name('downloadSmkpo');
    Route::get('file-sharing-pinter-smpko/view/{id}', [App\Http\Controllers\FileSmkpoController::class, 'view'])->name('viewSmkpo');
    Route::get('file-sharing-pinter-smpko/preview/{id}', [App\Http\Controllers\FileSmkpoController::class, 'preview'])->name('file.preview');
});
// Viewer PDF (wai/flipbook): route /pdf/remote mengambil URL apa pun dari sisi server
// (celah SSRF) dan tidak dipakai aplikasi, jadi selalu 404. Nama route dipertahankan
// karena dipakai paket. Login dan batas host untuk /pdf diatur di config/flipbook.php.
Route::any('pdf/remote', fn () => abort(404))->name('flipbook.remote');
// Materi ppt/doc untuk Office Online viewer: URL bertanda tangan yang berlaku sementara (dibuat di halaman belajar).
Route::get('materi/office/{content}/{filename}', [App\Http\Controllers\MaterialFileController::class, 'office'])->name('material.office')->middleware('signed:relative');
Route::post('get/telegram', [App\Http\Controllers\ApiController::class, 'getTelegram'])->middleware('throttle:telegram-check');

Route::get('dashboard', [App\Http\Controllers\HomeController::class, 'dashboard']);
// List pages: search/filter requests are rate limited (throttle:search, config/rate_limit.php).
Route::any('course/{action}', [App\Http\Controllers\CourseController::class, 'manage'])->middleware('throttle:search');
Route::any('mycourse/{action}', [App\Http\Controllers\MyCourseController::class, 'manage'])->middleware('throttle:search');
Route::any('mycertificate/{action}', [App\Http\Controllers\MyCertificateController::class, 'manage']);
Route::any('event/{action}', [App\Http\Controllers\EventController::class, 'manage']);
Route::any('ticket/{action}', [App\Http\Controllers\TicketController::class, 'manage'])->middleware('throttle:search');
Route::any('profile/{action}', [App\Http\Controllers\HomeController::class, 'profile']);
// Changing the phone number requires password re-auth + OTP to the new number.
Route::post('profile/change_phone/send_otp', [App\Http\Controllers\HomeController::class, 'changePhoneSendOtp'])->middleware('throttle:otp-send');
Route::post('profile/change_phone/verify', [App\Http\Controllers\HomeController::class, 'changePhoneVerify'])->middleware('throttle:otp-verify');
// Verifikasi email untuk user yang sudah login (pengingat non-blocking).
Route::post('profile/verify_email/send_otp', [App\Http\Controllers\HomeController::class, 'verifyEmailSendOtp'])->middleware('throttle:otp-send');
Route::post('profile/verify_email/verify', [App\Http\Controllers\HomeController::class, 'verifyEmailConfirm'])->middleware('throttle:otp-verify');
Route::any('general/{action}', [App\Http\Controllers\HomeController::class, 'general']);

Route::any('management/user/{action}', [App\Http\Controllers\ManagementController::class, 'user'])->middleware('throttle:search');
// Route::any('setting/role/{action}', [App\Http\Controllers\SettingController::class, 'role']);
Route::any('setting/app/{action}', [App\Http\Controllers\SettingController::class, 'app']);
Route::any('setting/watzap/{action}', [App\Http\Controllers\SettingController::class, 'watzap']);
Route::any('setting/upload/{action}', [App\Http\Controllers\SettingController::class, 'upload']);
Route::any('sharing/dashboard/{action}', [App\Http\Controllers\SharingController::class, 'dashboard']);
Route::any('sharing/document/{action}', [App\Http\Controllers\SharingController::class, 'document']);
Route::any('logs/{action}', [App\Http\Controllers\SettingController::class, 'log'])->middleware('throttle:search');
Route::any('master/course/{action}', [App\Http\Controllers\MasterDataController::class, 'course'])->middleware('throttle:search');
Route::any('master/course/category/{action}', [App\Http\Controllers\MasterDataController::class, 'courseCategory'])->middleware('throttle:search');
Route::any('master/course/{course_id}/sub/{action}', [App\Http\Controllers\MasterDataController::class, 'courseSub'])->middleware('throttle:search');
Route::any('master/course/{course_id}/content/{action}', [App\Http\Controllers\MasterDataController::class, 'courseContent'])->middleware('throttle:search');
Route::any('master/course/{course_id}/question/{action}', [App\Http\Controllers\MasterDataController::class, 'courseQuestion'])->middleware('throttle:search');
Route::any('master/course/{course_id}/quiz/{action}', [App\Http\Controllers\MasterDataController::class, 'courseQuiz'])->middleware('throttle:search');
Route::any('master/course/{course_id}/survey/{action}', [App\Http\Controllers\MasterDataController::class, 'courseSurvey'])->middleware('throttle:search');
Route::any('master/event/{action}', [App\Http\Controllers\MasterDataController::class, 'event'])->middleware('throttle:search');
Route::any('master/survey/{action}', [App\Http\Controllers\MasterDataController::class, 'survey'])->middleware('throttle:search');
Route::any('monitoring/course/{action}', [App\Http\Controllers\MonitoringController::class, 'course'])->middleware('throttle:search');
Route::any('monitoring/ulasan/{action}', [App\Http\Controllers\MonitoringUlasanController::class, 'manage'])->middleware('throttle:search');
