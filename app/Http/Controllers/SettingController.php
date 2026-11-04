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
use App\Services\Settings\AppCredentials;
use App\Support\UserRolePolicy;
use Illuminate\Validation\Rule;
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

    // Pengaturan App dan Whatsapp memuat kredensial gateway/SMTP: khusus Super Admin.
    public function app(Request $request, $action=null)
    {
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                $mailSource = app(AppCredentials::class)->mailSource();
                $plaintextColumns = $data ? $data->plaintextCredentials(['password_mail']) : [];
                return view('modules.setting.app.'.$action, compact('data', 'mailSource', 'plaintextColumns'));
                break;
            case 'update':
                $request->validate([                    
                    'name' => 'required|max:255',                    
                    'password_mail' => 'nullable|max:255',
                    'manual_book' => uploadPolicy()->rules('manual_book', false),
                    'logo' => uploadPolicy()->rules('app_logo', false),
                ], array_merge([
                    'required' => 'Wajib diisi!',
                ], uploadPolicy()->messages('manual_book', 'manual_book'), uploadPolicy()->messages('logo', 'app_logo')));

                $data = Apps::uuid($request->id);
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

                return $this->savedSettings('setting/app/index', 'Config berhasil di perbarui.');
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

    public function watzap(Request $request, $action=null){
        if (!isSuperAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                $watzapSource = app(AppCredentials::class)->watzapSource();
                $plaintextColumns = $data ? $data->plaintextCredentials(['api_key_watzap', 'number_key_watzap']) : [];
                return view('modules.setting.watzap.'.$action, compact('data', 'watzapSource', 'plaintextColumns'));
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

                if ($request->filled('api_key_watzap')) {
                    $data->api_key_watzap = $request->api_key_watzap;
                }
                if ($request->filled('number_key_watzap')) {
                    $data->number_key_watzap = $request->number_key_watzap;
                }

                addToLog('Merubah data konfigurasi whatsapp');
                $data->save();

                return $this->savedSettings('setting/watzap/index', 'Whatsapp berhasil di perbarui.');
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

    // After saving App/Whatsapp settings: drop cached credentials so the next request uses the new values.
    private function savedSettings(string $redirect, string $message)
    {
        $response = redirect($redirect)->with('success', $message);

        if (!app(AppCredentials::class)->forget()) {
            Log::warning('Cache pengaturan di Redis gagal dibersihkan setelah pengaturan disimpan.');
            $response->with('warning', 'Cache pengaturan gagal dibersihkan, perubahan berlaku paling lambat 60 menit.');
        }

        return $response;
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
