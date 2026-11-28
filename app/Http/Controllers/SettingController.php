<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use App\Models\User;
use App\Models\Roles;
use App\Models\Apps;
use App\Models\LogActivity;
use App\Jobs\SendCredentialChangeNotice;
use App\Services\Settings\AppCredentials;
use App\Services\Settings\CacheStatus;
use App\Services\Settings\CredentialChangeGuard;
use App\Services\Siasn\SiasnBaseUrl;
use App\Services\Siasn\SiasnGateway;
use App\Support\UserRolePolicy;
use App\Services\Security\PasswordExpiry;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\RateLimiter;
use Closure;
use DB, Storage, Log;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function role(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        switch ($action) {
            case 'index':
                $role = Roles::whereNull('deleted_at')->get();
                return view('modules.setting.role.'.$action, compact('role'));
            
                break;
            default:
                abort(404);
                break;
        }
    }

    public function log(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        switch ($action) {
            default:                
                $param['limit'] = $request->limit ?? 10;
                $param['name'] = getSearchText($request->name);
                $param['subject'] = getSearchText($request->subject);
                $param['url'] = getSearchText($request->url);
                $param['date_from'] = $this->logFilterDate($request->date_from);
                $param['date_to'] = $this->logFilterDate($request->date_to);

                $list['role'] = ['All' => 'Semua', 'Admin' => 'Admin', 'Peserta' => 'Peserta'];
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Pengajuan' => 'Pengajuan', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['name']) {
                    // The account that acted, or the admin behind a "login sebagai" session.
                    $q .= " and (user_id in (select id from users where name ilike ?) or admin_id in (select id from users where name ilike ?))";
                    $qb[] = getLikePattern($param['name']);
                    $qb[] = getLikePattern($param['name']);
                }
                if ($param['subject']) { $q .= " and subject ilike ?"; $qb[] = getLikePattern($param['subject']); }
                if ($param['url']) { $q .= " and url ilike ?"; $qb[] = getLikePattern($param['url']); }
                if ($param['date_from']) { $q .= " and created_at >= ?"; $qb[] = $param['date_from'].' 00:00:00'; }
                if ($param['date_to']) { $q .= " and created_at < ?"; $qb[] = date('Y-m-d', strtotime($param['date_to'].' +1 day')).' 00:00:00'; }
                // Admin tidak melihat aktivitas Super Admin, termasuk yang dilakukan lewat "login sebagai".
                // Role yang dipakai adalah role akun saat ini; log tanpa akun tetap tampil.
                if (!isSuperAdmin()) {
                    $q .= " and (user_id is null or user_id not in (select id from users where role=?))";
                    $q .= " and (admin_id is null or admin_id not in (select id from users where role=?))";
                    $qb[] = UserRolePolicy::SUPER_ADMIN;
                    $qb[] = UserRolePolicy::SUPER_ADMIN;
                }

                try {
                    $users = LogActivity::with(['user', 'admin'])->whereRaw("id is not null".$q, $qb)->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.setting.log.'.$action, compact('users', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('setting/log/index');
                }
                break;

        }
    }

    // Kolom kredensial per set (Pengaturan -> App untuk SMTP, Pengaturan -> Whatsapp
    // untuk WatZap) beserta label field yang dipakai di log dan notifikasi (tanpa nilai).
    private const SMTP_FIELDS = ['host_mail' => 'host', 'port_mail' => 'port', 'user_mail' => 'user', 'password_mail' => 'password'];
    private const WATZAP_FIELDS = ['api_key_watzap' => 'API key', 'number_key_watzap' => 'number key'];
    // SIASN memakai nama kolom sebagai label (Log Aktivitas dan notifikasi, tanpa nilai).
    private const SIASN_FIELDS = ['siasn_base_url' => 'siasn_base_url', 'siasn_username' => 'siasn_username', 'siasn_password' => 'siasn_password'];
    private const SECRET_INPUTS = ['password_mail', 'api_key_watzap', 'number_key_watzap', 'siasn_username', 'siasn_password', CredentialChangeGuard::PASSWORD_FIELD];

    // Pengaturan App dan Whatsapp memuat kredensial gateway/SMTP: khusus Super Admin.
    // Menyimpan atau menghapus kredensial wajib dikonfirmasi dengan password akun.
    public function app(Request $request, $action=null)
    {
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update', 'clear_credentials']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                $mailSource = app(AppCredentials::class)->mailSource();
                $plaintextColumns = $data ? $data->plaintextCredentials(['password_mail']) : [];
                $hasStoredCredentials = $data ? $this->filledCredentialFields($data, self::SMTP_FIELDS) !== [] : false;
                return view('modules.setting.app.'.$action, compact('data', 'mailSource', 'plaintextColumns', 'hasStoredCredentials'));
                break;
            case 'update':
                $request->validate([                    
                    'name' => 'required|max:255',                    
                    'host_mail' => 'nullable|string|max:255',
                    'user_mail' => 'nullable|string|max:255',
                    'port_mail' => 'nullable|integer|between:1,65535',
                    'password_mail' => 'nullable|max:255',
                    'manual_book' => uploadPolicy()->rules('manual_book', false),
                    'logo' => uploadPolicy()->rules('app_logo', false),
                ], array_merge([
                    'required' => 'Wajib diisi!',
                    'port_mail.integer' => 'Port Mail harus berupa angka.',
                    'port_mail.between' => 'Port Mail harus antara 1 dan 65535.',
                ], uploadPolicy()->messages('manual_book', 'manual_book'), uploadPolicy()->messages('logo', 'app_logo')));

                $data = Apps::uuid($request->id);

                // Kredensial SMTP yang berubah (password: diisi = berubah). Pengaturan lain
                // (nama, logo, manual book) tidak meminta konfirmasi password.
                $changed = [];
                foreach (['host_mail', 'port_mail', 'user_mail'] as $column) {
                    if (trim((string) $data->{$column}) !== trim((string) $request->input($column))) {
                        $changed[] = self::SMTP_FIELDS[$column];
                    }
                }
                if ($request->filled('password_mail')) {
                    $changed[] = self::SMTP_FIELDS['password_mail'];
                }

                $guard = app(CredentialChangeGuard::class);
                $previousSmtp = null;
                if ($changed) {
                    $error = $guard->confirmPassword($request, SendCredentialChangeNotice::SET_SMTP);
                    if ($error !== null) {
                        return $this->credentialConfirmationFailed($request, $error);
                    }
                    $previousSmtp = app(AppCredentials::class)->activeSmtp();
                }

                $data->name = $request->name;
                $data->host_mail = $request->host_mail;
                $data->user_mail = $request->user_mail;
                // Password tidak pernah ditampilkan kembali: kosong = tidak diubah.
                if ($request->filled('password_mail')) {
                    $data->password_mail = $request->password_mail;
                }
                $data->port_mail = $request->port_mail;

                $destinationPath = null;
                if ($request->hasFile('logo')) {
                    $uploaded = $request->file('logo');
                    $extension = $uploaded->getClientOriginalExtension();

                    $filename = Str::uuid()->toString().'.'.$extension;
                    $destinationPath = 'config/logo_'.$filename;
                    $data->logo = $destinationPath;
                    Storage::put($destinationPath, file_get_contents($request->file('logo')->getRealPath()));
                }

                if ($request->hasFile('manual_book')) {
                    $uploaded = $request->file('manual_book');
                    $extension = $uploaded->getClientOriginalExtension();

                    $filename = Str::uuid()->toString().'.'.$extension;
                    $destinationPath = 'config/manual_book_'.$filename;
                    $data->manual_book = $destinationPath;
                    Storage::put($destinationPath, file_get_contents($request->file('manual_book')->getRealPath()));
                }

                addToLog('Merubah data konfigurasi aplikasi');
                $data->save();

                return $this->savedSettings('setting/app/index', 'Config berhasil di perbarui.', function () use ($guard, $changed, $previousSmtp) {
                    if ($changed) {
                        $guard->record(SendCredentialChangeNotice::SET_SMTP, 'mengubah', $changed, $previousSmtp);
                    }
                });
                break;

            case 'clear_credentials':
                return $this->clearCredentials($request, SendCredentialChangeNotice::SET_SMTP, self::SMTP_FIELDS, 'setting/app/index');
                break;
                
            default:
                abort(404);
                break;
        }
    }

    // Batas upload global (ukuran + tipe file dari daftar tetap): khusus Super Admin, seperti Pengaturan App.
    public function upload(Request $request, $action=null)
    {
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        $policy = uploadPolicy();
        switch ($action) {
            case 'index':
                $global = $policy->global();
                $catalog = $policy->catalog();
                $points = $policy->points();
                $serverLimitMb = $policy->serverLimitMb();
                return view('modules.setting.upload.'.$action, compact('policy', 'global', 'catalog', 'points', 'serverLimitMb'));
                break;

            case 'update':
                $serverLimitMb = $policy->serverLimitMb();
                $catalogKeys = array_keys($policy->catalog());
                $request->validate([
                    'upload_max_size_mb' => array_filter(['required', 'integer', 'min:1', $serverLimitMb ? 'max:'.$serverLimitMb : null]),
                    'upload_allowed_types' => 'required|array|min:1',
                    'upload_allowed_types.*' => ['string', Rule::in($catalogKeys)],
                ], [
                    'required' => 'Wajib diisi!',
                    'upload_max_size_mb.integer' => 'Ukuran maksimum harus bilangan bulat (MB).',
                    'upload_max_size_mb.min' => 'Ukuran maksimum minimal 1 MB.',
                    'upload_max_size_mb.max' => 'Ukuran maksimum tidak boleh melebihi batas server ('.$serverLimitMb.' MB). Naikkan dulu batas upload PHP dan web server bila butuh file lebih besar.',
                    'upload_allowed_types.required' => 'Pilih minimal satu tipe file.',
                    'upload_allowed_types.min' => 'Pilih minimal satu tipe file.',
                    'upload_allowed_types.*.in' => 'Tipe file tidak tersedia pada daftar.',
                ]);

                // Keep the order of the fixed list; unknown values were rejected above.
                $types = array_values(array_intersect($catalogKeys, (array) $request->upload_allowed_types));
                $closed = $policy->pointsClosedBy($types);
                if ($closed) {
                    return back()->withInput()->withErrors([
                        'upload_allowed_types' => 'Pengaturan ini menutup upload berikut karena tidak ada tipe file yang tersisa: '.implode(', ', $closed).'. Centang minimal satu tipe yang dipakai upload tersebut.',
                    ]);
                }

                $data = Apps::firstOrFail();
                $before = $policy->global();
                $data->upload_max_size_mb = (int) $request->upload_max_size_mb;
                $data->upload_allowed_types = json_encode($types);
                $data->save();
                $policy->refresh();

                $added = array_diff($types, $before['types']);
                $removed = array_diff($before['types'], $types);
                $subject = 'Merubah batas upload: ukuran maksimum '.$before['max_mb'].' MB -> '.$data->upload_max_size_mb.' MB';
                if ($added) {
                    $subject .= '; tipe ditambah: '.implode(', ', $added);
                }
                if ($removed) {
                    $subject .= '; tipe dihapus: '.implode(', ', $removed);
                }
                addToLog($subject);

                return redirect('setting/upload/index')->with('success', 'Batas upload berhasil diperbarui.');
                break;

            default:
                abort(404);
                break;
        }
    }

    // Pengaturan -> Keamanan Akun: masa berlaku password (Admin dan Super Admin).
    public function security(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        $expiry = app(PasswordExpiry::class);
        switch ($action) {
            case 'index':
                $months = $expiry->months();
                $maxMonths = PasswordExpiry::MAX_MONTHS;
                return view('modules.setting.security.'.$action, compact('months', 'maxMonths'));
                break;

            case 'update':
                $request->validate([
                    'password_expiry_months' => 'required|integer|between:0,'.PasswordExpiry::MAX_MONTHS,
                ], [
                    'required' => 'Wajib diisi!',
                    'password_expiry_months.integer' => 'Masa berlaku harus bilangan bulat (bulan).',
                    'password_expiry_months.between' => 'Masa berlaku harus antara 0 dan '.PasswordExpiry::MAX_MONTHS.' bulan.',
                ]);

                $data = Apps::firstOrFail();
                $before = (int) $data->password_expiry_months;
                $data->password_expiry_months = (int) $request->password_expiry_months;
                $data->save();
                $expiry->refresh();

                $label = fn (int $months) => $months === 0 ? 'nonaktif' : $months.' bulan';
                if ($before !== (int) $data->password_expiry_months) {
                    addToLog('Merubah masa berlaku password: '.$label($before).' -> '.$label((int) $data->password_expiry_months));
                }

                return redirect('setting/security/index')->with('success', 'Pengaturan keamanan akun berhasil diperbarui.');
                break;

            default:
                abort(404);
                break;
        }
    }

    public function watzap(Request $request, $action=null){
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update', 'clear_credentials']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                $watzapSource = app(AppCredentials::class)->watzapSource();
                $plaintextColumns = $data ? $data->plaintextCredentials(['api_key_watzap', 'number_key_watzap']) : [];
                $hasStoredCredentials = $data ? $this->filledCredentialFields($data, self::WATZAP_FIELDS) !== [] : false;
                return view('modules.setting.watzap.'.$action, compact('data', 'watzapSource', 'plaintextColumns', 'hasStoredCredentials'));
                break;
            case 'update':
                $data = Apps::uuid($request->id);

                // Key tidak pernah ditampilkan kembali: kosong = tidak diubah (wajib bila belum tersimpan).
                // API key baru selalu disertai number key baru, supaya pasangannya dari akun yang sama.
                $request->validate([
                    'api_key_watzap' => [Rule::requiredIf(empty($data->api_key_watzap)), 'nullable', 'max:255'],
                    'number_key_watzap' => [Rule::requiredIf(empty($data->number_key_watzap)), 'required_with:api_key_watzap', 'nullable', 'max:255'],
                ], [
                    'required' => 'Wajib diisi!',
                    'number_key_watzap.required_with' => 'Number key wajib diisi ulang saat API key diganti.',
                ]);

                $changed = [];
                foreach (self::WATZAP_FIELDS as $column => $label) {
                    if ($request->filled($column)) {
                        $changed[] = $label;
                    }
                }

                $guard = app(CredentialChangeGuard::class);
                if ($changed) {
                    $error = $guard->confirmPassword($request, SendCredentialChangeNotice::SET_WATZAP);
                    if ($error !== null) {
                        return $this->credentialConfirmationFailed($request, $error);
                    }
                }

                if ($request->filled('api_key_watzap')) {
                    $data->api_key_watzap = $request->api_key_watzap;
                }
                if ($request->filled('number_key_watzap')) {
                    $data->number_key_watzap = $request->number_key_watzap;
                }

                addToLog('Merubah data konfigurasi whatsapp');
                $data->save();

                return $this->savedSettings('setting/watzap/index', 'Whatsapp berhasil di perbarui.', function () use ($guard, $changed) {
                    if ($changed) {
                        $guard->record(SendCredentialChangeNotice::SET_WATZAP, 'mengubah', $changed);
                    }
                });
                break;
            case 'clear_credentials':
                return $this->clearCredentials($request, SendCredentialChangeNotice::SET_WATZAP, self::WATZAP_FIELDS, 'setting/watzap/index');
                break;
            case 'info':
                // Status key yang sedang aktif (env atau tersimpan). Hanya data tampilan
                // yang dikirim ke browser; key akun dan key nomor tetap di server.
                $credentials = app(AppCredentials::class);
                $active = $credentials->watzap(false);
                if ($active === null) {
                    return response()->json(['status' => 'ERROR', 'source' => null]);
                }

                $result = $credentials->checkingKey($active['api_key']);
                $license = $credentials->activeLicense($result, $active);
                // Akun WatZap menjawab, tapi number key tersimpan bukan salah satu nomornya.
                $missing = $license === null && $active['source'] === AppCredentials::SOURCE_DATABASE
                    && !empty($result['data']['licenses_key']);

                return response()->json([
                    'status' => is_array($result) && !empty($result['data']) ? 'OK' : 'ERROR',
                    'source' => $active['source'],
                    'message' => $missing ? 'Number key tidak ditemukan pada akun WatZap ini' : null,
                    'wa_number' => $license['wa_number'] ?? null,
                    'expires_on' => $result['data']['expires_on'] ?? null,
                    'is_connected' => ($license['is_connected'] ?? false) === true,
                ]);
                break;
            default:
                abort(404);
                break;
        }
    }

    // Pengaturan SIASN (base URL, username, password): khusus Super Admin. Username dan
    // password tersimpan terenkripsi dan tidak pernah ditampilkan kembali. Menyimpan atau
    // menghapus wajib konfirmasi password; "Tes koneksi" tidak menyimpan apa pun.
    public function siasn(Request $request, $action=null)
    {
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update', 'clear_credentials', 'test_connection']);
        switch ($action) {
            case 'index':
                $data = Apps::firstOrFail();
                $siasn = app(AppCredentials::class)->siasn();
                $siasnSource = $siasn['source'];
                $activeBaseUrl = $siasn['base_url'];
                $storedFields = $this->filledCredentialFields($data, self::SIASN_FIELDS);
                $hasStoredCredentials = $storedFields !== [];
                $plaintextColumns = $data->plaintextCredentials(['siasn_username', 'siasn_password']);
                return view('modules.setting.siasn.'.$action, compact('data', 'siasnSource', 'activeBaseUrl', 'storedFields', 'hasStoredCredentials', 'plaintextColumns'));
                break;

            case 'update':
                $request->validate([
                    'siasn_base_url' => ['nullable', 'string', 'max:'.SiasnBaseUrl::MAX_LENGTH, $this->siasnBaseUrlRule()],
                    'siasn_username' => 'nullable|string|max:255',
                    'siasn_password' => 'nullable|string|max:255',
                ]);

                $data = Apps::firstOrFail();

                // Base URL tampil di form: berbeda = berubah (kosong = kembali ke env/default).
                // Username/password tidak pernah ditampilkan: diisi = berubah, kosong = tidak diubah.
                $baseUrl = trim((string) $request->input('siasn_base_url'));
                $changed = [];
                if ($baseUrl !== trim((string) $data->siasn_base_url)) {
                    $changed[] = self::SIASN_FIELDS['siasn_base_url'];
                }
                foreach (['siasn_username', 'siasn_password'] as $column) {
                    if ($request->filled($column)) {
                        $changed[] = self::SIASN_FIELDS[$column];
                    }
                }

                if ($changed === []) {
                    return redirect('setting/siasn/index')->with('success', 'Tidak ada perubahan kredensial SIASN.');
                }

                $guard = app(CredentialChangeGuard::class);
                $error = $guard->confirmPassword($request, SendCredentialChangeNotice::SET_SIASN);
                if ($error !== null) {
                    return $this->credentialConfirmationFailed($request, $error);
                }

                $data->siasn_base_url = $baseUrl !== '' ? $baseUrl : null;
                if ($request->filled('siasn_username')) {
                    $data->siasn_username = trim((string) $request->input('siasn_username'));
                }
                if ($request->filled('siasn_password')) {
                    $data->siasn_password = (string) $request->input('siasn_password');
                }
                $data->save();

                return $this->savedSettings('setting/siasn/index', 'Pengaturan SIASN berhasil diperbarui.', function () use ($guard, $changed) {
                    $guard->record(SendCredentialChangeNotice::SET_SIASN, 'mengubah', $changed);
                });
                break;

            case 'clear_credentials':
                return $this->clearCredentials($request, SendCredentialChangeNotice::SET_SIASN, self::SIASN_FIELDS, 'setting/siasn/index');
                break;

            case 'test_connection':
                return $this->testSiasnConnection($request);
                break;

            default:
                abort(404);
                break;
        }
    }

    // Pengaturan -> Status Cache (khusus Super Admin). Halaman hanya membaca konfigurasi;
    // ping Redis baru dijalankan lewat tombol "Cek koneksi" (cacheCheck).
    public function cache(Request $request, $action=null)
    {
        if (!isSuperAdmin()) abort(403);
        switch ($action) {
            case 'index':
                $summary = app(CacheStatus::class)->summary();
                return view('modules.setting.cache.'.$action, compact('summary'));
                break;
            case 'check':
                // Route POST setting/cache/check ditangani cacheCheck(); metode lain ditolak.
                abort(405);
                break;
            default:
                abort(404);
                break;
        }
    }

    // "Cek koneksi" di Status Cache: ping Redis sesuai urutan OtpRedisStore. Respons hanya
    // berisi label, status, latency, dan kategori error, tanpa host, URL, maupun password.
    public function cacheCheck(Request $request)
    {
        if (!isSuperAdmin()) abort(403);

        $result = app(CacheStatus::class)->check();
        addToLog('Cek koneksi cache: redis aktif '.$result['redis_active']);

        return response()->json($result);
    }

    // "Tes koneksi": login ke SIASN dengan nilai di form (belum disimpan), tanpa menyimpan
    // apa pun. Base URL kosong memakai base URL yang sedang dipakai (tersimpan, atau
    // SIASN_BASE_URL/default bila kolomnya kosong).
    // Username/password tersimpan hanya dipakai (bila salah satu field dikosongkan) untuk
    // base URL yang SAMA dengan base URL yang sedang dipakai, supaya kredensial tersimpan
    // tidak pernah dapat dikirim ke host lain tanpa diketik ulang. Hanya "Berhasil" atau
    // "Gagal: <alasan umum>" yang dikirim ke browser, tanpa token maupun respons mentah.
    private function testSiasnConnection(Request $request)
    {
        $rateKey = 'siasn-connection-test:'.session('id');
        $maxAttempts = max(1, (int) config('rate_limit.siasn_connection_test_per_minute', 5));
        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $seconds = max(1, RateLimiter::availableIn($rateKey));
            return response()->json(['status' => 'ERROR', 'message' => 'Gagal: terlalu banyak tes koneksi. Coba lagi dalam '.$seconds.' detik.'], 429);
        }
        RateLimiter::hit($rateKey, 60);

        foreach (['siasn_base_url', 'siasn_username', 'siasn_password'] as $field) {
            $value = $request->input($field);
            if ($value !== null && (!is_string($value) || mb_strlen($value) > 255)) {
                return $this->siasnTestResult(false, 'isian tidak valid.');
            }
        }

        $stored = Apps::firstOrFail();
        $storedBaseUrl = trim((string) $stored->siasn_base_url);
        $activeBaseUrl = $storedBaseUrl !== '' ? $storedBaseUrl : trim((string) config('siasn.base_url'));
        $formBaseUrl = trim((string) $request->input('siasn_base_url'));
        $baseUrl = $formBaseUrl !== '' ? $formBaseUrl : $activeBaseUrl;

        // Aturan base URL yang sama dengan saat menyimpan, diperiksa sebelum request dikirim.
        $urlProblem = SiasnBaseUrl::problem($baseUrl);
        if ($urlProblem !== null) {
            return $this->siasnTestResult(false, $urlProblem);
        }

        $usesStoredSecrets = !$request->filled('siasn_username') || !$request->filled('siasn_password');
        if ($usesStoredSecrets && SiasnBaseUrl::normalize($baseUrl) !== SiasnBaseUrl::normalize($activeBaseUrl)) {
            return $this->siasnTestResult(false, 'isi username dan password untuk menguji base URL lain.');
        }

        $credentials = [
            'base_url' => $baseUrl,
            'username' => $request->filled('siasn_username') ? trim((string) $request->input('siasn_username')) : $stored->siasn_username,
            'password' => $request->filled('siasn_password') ? (string) $request->input('siasn_password') : $stored->siasn_password,
            'source' => AppCredentials::SOURCE_DATABASE,
        ];

        $reasons = [
            SiasnGateway::RESULT_NOT_CONFIGURED => 'username dan password SIASN belum diisi.',
            SiasnGateway::RESULT_INVALID_URL => 'base URL tidak diizinkan.',
            SiasnGateway::RESULT_UNREACHABLE => 'tidak dapat terhubung ke server SIASN.',
            SiasnGateway::RESULT_REJECTED => 'autentikasi ditolak oleh SIASN.',
        ];
        $result = app(SiasnGateway::class)->login($credentials)['result'];

        return $this->siasnTestResult(
            $result === SiasnGateway::RESULT_OK,
            $reasons[$result] ?? 'tidak dapat terhubung ke server SIASN.',
            SiasnBaseUrl::hostForLog($baseUrl)
        );
    }

    // Log Aktivitas mencatat host tujuan (bila tes sampai ke tahap login), tanpa path,
    // username, password, maupun token.
    private function siasnTestResult(bool $success, string $reason, ?string $host = null)
    {
        addToLog('Tes koneksi SIASN'.($host !== null ? ' ke '.$host : '').': '.($success ? 'berhasil' : 'gagal'));

        return response()->json($success
            ? ['status' => 'OK', 'message' => 'Berhasil']
            : ['status' => 'ERROR', 'message' => 'Gagal: '.lcfirst($reason)]);
    }

    // Validation rule for the SIASN base URL field (see SiasnBaseUrl for the rules).
    private function siasnBaseUrlRule(): Closure
    {
        return function ($attribute, $value, $fail) {
            if ($value === null || trim((string) $value) === '') {
                return;
            }
            $problem = SiasnBaseUrl::problem($value);
            if ($problem !== null) {
                $fail($problem);
            }
        };
    }

    // After saving App/Whatsapp settings: drop cached credentials so the next request uses the new values.
    // $afterForget runs once the cache is cleared (log + notice about the new credentials).
    private function savedSettings(string $redirect, string $message, ?callable $afterForget = null)
    {
        $response = redirect($redirect)->with('success', $message);

        if (!app(AppCredentials::class)->forget()) {
            Log::warning('Cache pengaturan di Redis gagal dibersihkan setelah pengaturan disimpan.');
            $response->with('warning', 'Cache pengaturan gagal dibersihkan, perubahan berlaku paling lambat 60 menit.');
        }

        if ($afterForget !== null) {
            $afterForget();
        }

        return $response;
    }

    // "Hapus isian, gunakan environment": empties every credential column of one set
    // (SMTP or WatZap) after the password confirmation, so the environment is used again.
    private function clearCredentials(Request $request, string $set, array $fields, string $redirect)
    {
        $guard = app(CredentialChangeGuard::class);
        $error = $guard->confirmPassword($request, $set);
        if ($error !== null) {
            return $this->credentialConfirmationFailed($request, $error, 'clear');
        }

        $data = Apps::firstOrFail();
        $cleared = $this->filledCredentialFields($data, $fields);
        if ($cleared === []) {
            return redirect($redirect)->with('success', 'Isian kredensial '.$set.' di halaman ini sudah kosong. Tidak ada yang diubah.');
        }

        $previousSmtp = $set === SendCredentialChangeNotice::SET_SMTP ? app(AppCredentials::class)->activeSmtp() : null;
        foreach (array_keys($fields) as $column) {
            $data->{$column} = null;
        }
        $data->save();

        return $this->savedSettings($redirect, 'Isian kredensial '.$set.' dihapus. Aplikasi kini memakai kredensial '.$set.' dari environment bila tersedia.', function () use ($guard, $set, $cleared, $previousSmtp) {
            $guard->record($set, 'menghapus', $cleared, $previousSmtp);
        });
    }

    // Labels of the credential columns that hold a value (checked on the raw column,
    // so an undecryptable or plaintext value also counts as filled).
    private function filledCredentialFields(Apps $data, array $fields): array
    {
        $filled = [];
        foreach ($fields as $column => $label) {
            $raw = $data->getRawOriginal($column);
            if ($raw !== null && trim((string) $raw) !== '') {
                $filled[] = $label;
            }
        }

        return $filled;
    }

    // Wrong/missing password or too many attempts: nothing is saved. The form comes
    // back with the non-secret input and the password dialog open again.
    private function credentialConfirmationFailed(Request $request, string $error, string $dialog = 'save')
    {
        return back()
            ->withInput($request->except(self::SECRET_INPUTS))
            ->withErrors([CredentialChangeGuard::PASSWORD_FIELD => $error])
            ->with('credential_dialog', $dialog);
    }

    // Log filter date as Y-m-d, or null when missing or not a real date.
    private function logFilterDate($value)
    {
        if (!is_string($value)) {
            return null;
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : null;
    }
}
