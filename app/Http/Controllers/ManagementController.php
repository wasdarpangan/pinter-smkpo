<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\User\DataUserExport;
use App\Models\User;
use App\Models\Roles;
use DB;

class ManagementController extends Controller
{
    // Pilihan tipe pendaftaran; nilainya harus sama dengan yang dipakai RegisterController.
    private const REGISTRATION_TYPES = ['Pelaku Usaha' => 'Pelaku Usaha', 'Pengawas' => 'Pengawas'];

    // Ejaan lama yang sudah tersimpan dari form admin sebelumnya, tetap ikut terfilter agar data lama tidak hilang dari daftar.
    private const LEGACY_REGISTRATION_TYPE_ALIASES = ['Pengawas' => ['Pegawas']];

    public function __construct()
    {
        $this->middleware('auth-session');
    }

    /**
     * Mengembalikan tipe pendaftaran beserta ejaan lamanya untuk keperluan filter daftar pengguna.
     */
    private function registrationTypeWithLegacyAliases($registrationType)
    {
        return array_merge([$registrationType], self::LEGACY_REGISTRATION_TYPE_ALIASES[$registrationType] ?? []);
    }

    public function user(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        switch ($action) {
            case 'index':
                $param['email'] = $request->email ?? null;
                $param['name'] = $request->name ?? null;
                $param['nik'] = $request->nik ?? null;
                $param['phone_number'] = $request->phone_number ?? null;
                $param['role'] = $request->role ?? 'All';
                $param['status'] = $request->status ?? 'All';
                $param['type'] = $request->type ?? 'All';
                $param['limit'] = $request->limit ?? 10;
                
                $list['role'] = ['All' => 'Semua', 'Admin' => 'Admin', 'Peserta' => 'Peserta'];
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Pengajuan' => 'Pengajuan', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['type_regis'] = ['All' => 'Semua'] + self::REGISTRATION_TYPES;
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];

                $q = "";
                if ($param['email']) $q .= " and email ilike '%".$param['email']."%'";
                if ($param['name']) $q .= " and name ilike '%".$param['name']."%'";
                if ($param['phone_number']) $q .= " and phone_number ilike '%".$param['phone_number']."%'";
                if ($param['nik']) $q .= " and nik ilike '%".$param['nik']."%'";
                if ($param['role'] != 'All') $q .= " and role='".$param['role']."'";
                if ($param['status'] != 'All') $q .= " and status='".$param['status']."'";

                try {
                    $users = User::whereRaw("role!='Super Admin'".$q)
                        ->when($param['type'] != 'All', function ($query) use ($param) {
                            $query->whereIn('type', $this->registrationTypeWithLegacyAliases($param['type']));
                        })
                        ->orderBy('created_at', 'desc')
                        ->paginate($param['limit']);
                    return view('modules.management.user.'.$action, compact('users', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('management/user/index');
                }
                break;

            case 'create':
                $list['role'] = Roles::whereNull('deleted_at')->pluck('value','value')->toArray();
                $list['type_regis'] = self::REGISTRATION_TYPES;
                $title = 'Tambah';
                return view('modules.management.user.'.$action, compact('list', 'title'));
                break;

            case 'store':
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
                    'name' => 'required|max:255',
                    'nik' => 'required|numeric|digits:16',
                    'phone_number' => 'required|min:10|max:14|unique:users,phone_number',
                    'address' => 'required|max:255',
                    'company_name' => 'required|max:255',
                    'position' => 'required|max:255',
                    'type' => 'required|in:'.implode(',', array_keys(self::REGISTRATION_TYPES)),
                    'role' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                    'password.min' => 'Password minimal 8 karakter!',
                    'password.regex' => 'Password harus mengandung huruf besar, huruf kecil, angka dan karakter spesial!',
                    'type.in' => 'Tipe pendaftaran tidak valid!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                ]);

                $user = User::create([
                    'email' => $request->email,
                    'password' => bcrypt($request->password),
                    'name' => getTextSanitation($request->name),
                    'nik' => getTextSanitation($request->nik),
                    'phone_number' => getTextSanitation($request->phone_number),
                    'address' => getTextSanitation($request->address),
                    'company_name' => getTextSanitation($request->company_name),
                    'position' => getTextSanitation($request->position),
                    'type' => getTextSanitation($request->type),
                    'role' => $request->role,
                    'status' => 'Aktif',
                ]);
                addToLog('Menambah data pengguna '.$user->name);
                return redirect('management/user/index')->with('success', 'Pengguna '.$user->name.' berhasil ditambahkan.');
                break;

            case 'edit':
                $user = User::uuid($request->id);
                $list['role'] = Roles::whereNull('deleted_at')->pluck('value','value')->toArray();
                $list['type_regis'] = self::REGISTRATION_TYPES;
                $title = 'Ubah';
                return view('modules.management.user.create', compact('user', 'list', 'title'));
                break;

            case 'update':
                $user = User::uuid($request->id);
                $request->validate([
                    'email' => 'required|email:rfc,filter|max:100|unique:users,email,'.$user->id,
                    'name' => 'required|max:255',
                    'nik' => 'required|numeric|digits:16',
                    'phone_number' => 'required|min:10|max:14|unique:users,phone_number,'.$user->id,
                    'address' => 'required|max:255',
                    'company_name' => 'required|max:255',
                    'position' => 'required|max:255',
                    'role' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                ]);
                if ($request->new_password) {
                    $request->validate([
                        'new_password' => [
                            'required',
                            'string',
                            'min:8',              // must be at least 8 characters in length
                            'regex:/[a-z]/',      // must contain at least one lowercase letter
                            'regex:/[A-Z]/',      // must contain at least one uppercase letter
                            'regex:/[0-9]/',      // must contain at least one digit
                            'regex:/[@$!%*#?&]/', // must contain a special character
                        ],
                    ], [
                        'new_password.min' => 'Password minimal 8 karakter!',
                        'new_password.regex' => 'Password harus mengandung huruf besar, huruf kecil, angka dan karakter spesial!',
                    ]);
                }

                $user->email = $request->email;
                $user->name = getTextSanitation($request->name);
                $user->nik = getTextSanitation($request->nik);
                $user->phone_number = getTextSanitation($request->phone_number);
                $user->address = getTextSanitation($request->address);
                $user->company_name = getTextSanitation($request->company_name);
                $user->position = getTextSanitation($request->position);
                $user->role = $request->role;
                if ($request->new_password) {
                    $user->password = bcrypt($request->new_password);
                }
                $user->save();
                addToLog('Mengubah data pengguna '.$user->name);
                return redirect('management/user/index')->with('success', 'Pengguna '.$user->name.' berhasil diperbarui.');
                break;

            case 'detail':
                $user = User::uuid($request->id);
                return view('modules.management.user.'.$action, compact('user'));
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                $user->status = 'Tidak Aktif';
                $user->deleted_at = date('Y-m-d H:i:s');
                $user->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                $user->status = 'Aktif';
                $user->deleted_at = null;
                $user->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                $user->delete();
                return response()->json(['status' => 'OK']);
                break;

            case 'form_verification':
                $user = User::uuid($request->id);
                return view('modules.management.user.'.$action, compact('user'));
                break;

            case 'verification':
                $request->validate([
                    'status' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $user = User::uuid($request->id);
                if ($request->status == 'Diterima') {
                    $user->status = 'Aktif';
                    $user->deleted_at = null;
                    $user->phone_number_verified_at = date('Y-m-d H:i:s');
                    addToLog('Melakukan manual verifikasi diterima user >> '.$user->name);
                } else {
                    $user->status = 'Tidak Aktif';
                    $user->deleted_at = date('Y-m-d H:i:s');
                    addToLog('Melakukan manual verifikasi ditolak user >> '.$user->name);
                }
                $user->save();
                
                return redirect('management/user/index')->with('success', 'Pendaftaran '.$user->name.' berhasil diverifikasi.');
                break;

            case 'loginAss':
                $admin_id = session('id');
                $admin_name = session('name');
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                $user->last_login_at = date('Y-m-d H:i:s');
                $user->save();
                addToLog('Melakukan by pass login User >> '.$user->name);
                LoginController::putSession($user);
                session(['admin_id' => $admin_id]);
                session(['admin_name' => $admin_name]);
                // Random, session-only secret required by "Back Login User" (LoginController@loginAss).
                session(['impersonation_token' => Str::random(64)]);
                
                return response()->json(['status' => 'OK']);
                break;

            case 'export':
                $items = DB::table('users')->where('role', '!=', 'Super Admin')->orderBy('created_at', 'desc')->get();
                $export = new DataUserExport($items);
                return Excel::download($export, 'Data User Pengguna - '.date('YmdHis').'.xlsx');
                break;

            default:
                abort(404);
                break;
        }
    }
}
