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
use App\Models\CourseUser;
use App\Services\Learning\Recertification;
use App\Services\Privacy\UserDataEraser;
use App\Support\UserRolePolicy;
use App\Services\Security\PasswordExpiry;
use Illuminate\Validation\Rule;
use DB;

class ManagementController extends Controller
{
    // Pilihan tipe pendaftaran; nilainya harus sama dengan yang dipakai RegisterController.
    private const REGISTRATION_TYPES = ['Pelaku Usaha' => 'Pelaku Usaha', 'Pengawas' => 'Pengawas'];

    // Ejaan lama yang sudah tersimpan dari form admin sebelumnya, tetap ikut terfilter agar data lama tidak hilang dari daftar.
    private const LEGACY_REGISTRATION_TYPE_ALIASES = ['Pengawas' => ['Pegawas']];

    // Actions that change data: POST only, so they always carry a CSRF token
    // (Route::any would otherwise accept a GET link).
    private const MUTATING_ACTIONS = ['store', 'update', 'inactive', 'active', 'delete', 'verification', 'loginAss'];

    private function forbiddenJson(string $message)
    {
        return response()->json(['status' => 'ERROR', 'message' => $message], 403);
    }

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
        $this->requirePost($request, $action, self::MUTATING_ACTIONS);
        switch ($action) {
            case 'index':
                $param['email'] = getSearchText($request->email);
                $param['name'] = getSearchText($request->name);
                $param['nik'] = getSearchText($request->nik);
                $param['phone_number'] = getSearchText($request->phone_number);
                $param['role'] = $request->role ?? 'All';
                $param['status'] = $request->status ?? 'All';
                $param['type'] = $request->type ?? 'All';
                $param['limit'] = $request->limit ?? 10;
                
                // Akun Super Admin hanya terlihat (dan bisa difilter) oleh sesama Super Admin.
                $list['role'] = isSuperAdmin()
                    ? ['All' => 'Semua', 'Super Admin' => 'Super Admin', 'Admin' => 'Admin', 'Peserta' => 'Peserta']
                    : ['All' => 'Semua', 'Admin' => 'Admin', 'Peserta' => 'Peserta'];
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Pengajuan' => 'Pengajuan', 'Tidak Aktif' => 'Tidak Aktif', UserRolePolicy::STATUS_DELETED => UserRolePolicy::STATUS_DELETED];
                $list['type_regis'] = ['All' => 'Semua'] + self::REGISTRATION_TYPES;
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['email']) { $q .= " and email ilike ?"; $qb[] = getLikePattern($param['email']); }
                if ($param['name']) { $q .= " and name ilike ?"; $qb[] = getLikePattern($param['name']); }
                if ($param['phone_number']) { $q .= " and phone_number ilike ?"; $qb[] = getLikePattern($param['phone_number']); }
                if ($param['nik']) { $q .= " and nik ilike ?"; $qb[] = getLikePattern($param['nik']); }
                if ($param['role'] != 'All') { $q .= " and role=?"; $qb[] = $param['role']; }
                if ($param['status'] != 'All') { $q .= " and status=?"; $qb[] = $param['status']; }
                // Deleted (anonymised) accounts only show up when asked for explicitly.
                else { $q .= " and (status is null or status<>?)"; $qb[] = UserRolePolicy::STATUS_DELETED; }

                try {
                    $users = User::whereRaw("id is not null".$q, $qb)
                        ->when(!isSuperAdmin(), fn ($query) => $query->where('role', '!=', UserRolePolicy::SUPER_ADMIN))
                        ->when($param['type'] != 'All', function ($query) use ($param) {
                            $query->whereIn('type', $this->registrationTypeWithLegacyAliases($param['type']));
                        })
                        // Issued certificates per user, in the same query (no query per row).
                        ->select('users.*')
                        ->selectSub($this->issuedCertificates()->selectRaw('count(*)')->whereColumn('cert.user_id', 'users.id'), 'certificates_count')
                        ->orderBy('created_at', 'desc')
                        ->paginate($param['limit']);
                    return view('modules.management.user.'.$action, compact('users', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('management/user/index');
                }
                break;

            case 'create':
                $list['role'] = array_combine($roles = UserRolePolicy::assignableRoles(session('role')), $roles);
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
                    'role' => ['required', Rule::in(UserRolePolicy::validRoles())],
                ], [
                    'required' => 'Wajib diisi!',
                    'password.min' => 'Password minimal 8 karakter!',
                    'password.regex' => 'Password harus mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &)!',
                    'type.in' => 'Tipe pendaftaran tidak valid!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                    'role.in' => 'Role tidak valid!',
                ]);
                if (!in_array($request->role, UserRolePolicy::assignableRoles(session('role')), true)) {
                    abort(403, 'Anda tidak berhak memberikan role ini.');
                }

                $user = new User([
                    'email' => $request->email,
                    'password' => bcrypt($request->password),
                    'name' => getTextSanitation($request->name),
                    'nik' => getTextSanitation($request->nik),
                    'phone_number' => getTextSanitation($request->phone_number),
                    'address' => getTextSanitation($request->address),
                    'company_name' => getTextSanitation($request->company_name),
                    'position' => getTextSanitation($request->position),
                    'type' => getTextSanitation($request->type),
                    // Password chosen by the admin: the owner must replace it at first login.
                    'password_changed_at' => now(),
                    'must_change_password' => true,
                ]);
                // Guarded attributes: assigned explicitly, after assignableRoles() above.
                $user->role = $request->role;
                $user->status = 'Aktif';
                $user->save();
                addToLog('Menambah pengguna '.$user->id.' dengan role '.$user->role);
                return redirect('management/user/index')->with('success', 'Pengguna '.e($user->name).' berhasil ditambahkan.');
                break;

            case 'edit':
                $user = User::uuid($request->id);
                if (!UserRolePolicy::canEdit(session('role'), session('id'), $user) || $user->status === UserRolePolicy::STATUS_DELETED) {
                    abort(403);
                }
                // The account's own role can never be changed; others: the roles the actor may assign.
                $roles = UserRolePolicy::isSelf(session('id'), $user)
                    ? [$user->role]
                    : array_values(array_unique(array_merge([$user->role], UserRolePolicy::assignableRoles(session('role')))));
                $list['role'] = array_combine($roles, $roles);
                $list['type_regis'] = self::REGISTRATION_TYPES;
                $title = 'Ubah';
                return view('modules.management.user.create', compact('user', 'list', 'title'));
                break;

            case 'update':
                $user = User::uuid($request->id);
                if (!UserRolePolicy::canEdit(session('role'), session('id'), $user) || $user->status === UserRolePolicy::STATUS_DELETED) {
                    abort(403);
                }
                $request->validate([
                    'email' => 'required|email:rfc,filter|max:100|unique:users,email,'.$user->id,
                    'name' => 'required|max:255',
                    'nik' => 'required|numeric|digits:16',
                    'phone_number' => 'required|min:10|max:14|unique:users,phone_number,'.$user->id,
                    'address' => 'required|max:255',
                    'company_name' => 'required|max:255',
                    'position' => 'required|max:255',
                    'role' => ['required', Rule::in(UserRolePolicy::validRoles())],
                ], [
                    'required' => 'Wajib diisi!',
                    'email.unique' => 'Email sudah terdaftar didatabase, gunakan email yang lain!',
                    'phone_number.unique' => 'No WA sudah terdaftar didatabase, gunakan No WA yang lain!',
                    'role.in' => 'Role tidak valid!',
                ]);
                if (!UserRolePolicy::canChangeRole(session('role'), session('id'), $user, $request->role)) {
                    return back()->with('failed', 'Perubahan role tidak diizinkan.')->withInput(getSafeInput($request));
                }
                $oldRole = $user->role;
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
                        'new_password.regex' => 'Password harus mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &)!',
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
                    // Reset by an admin: the owner must replace it at the next login.
                    // An admin setting the own password chose it, so nothing is forced.
                    if (UserRolePolicy::isSelf(session('id'), $user)) {
                        PasswordExpiry::markChangedByUser($user);
                    } else {
                        PasswordExpiry::markSetByAdmin($user);
                    }
                }
                $user->save();
                addToLog('Mengubah data pengguna '.$user->id);
                if ($oldRole !== $user->role) {
                    addToLog('Mengubah role pengguna '.$user->id.': '.($oldRole ?? '-').' → '.$user->role);
                }
                return redirect('management/user/index')->with('success', 'Pengguna '.e($user->name).' berhasil diperbarui.');
                break;

            case 'detail':
                $user = User::uuid($request->id);
                if (!UserRolePolicy::canEdit(session('role'), session('id'), $user)) {
                    abort(403);
                }
                return view('modules.management.user.'.$action, compact('user'));
                break;

            case 'certificates':
                // Same access as Detail.
                $user = User::uuid($request->id);
                if (!UserRolePolicy::canEdit(session('role'), session('id'), $user)) {
                    abort(403);
                }
                $certificates = CourseUser::with('course')
                    ->whereIn('id', $this->issuedCertificates()->where('cert.user_id', $user->id)->select('cert.id'))
                    ->orderBy('feedback_at', 'desc')
                    ->get();
                $recert = Recertification::states($certificates);
                return view('modules.management.user.'.$action, compact('user', 'certificates', 'recert'));
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                if (!UserRolePolicy::canDeactivate(session('role'), session('id'), $user) || $user->status === UserRolePolicy::STATUS_DELETED) {
                    return $this->forbiddenJson('Anda tidak berhak menonaktifkan akun ini.');
                }
                addToLog('Menonaktifkan pengguna '.$user->id);
                $user->status = 'Tidak Aktif';
                $user->deleted_at = date('Y-m-d H:i:s');
                $user->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                if ($user->status === UserRolePolicy::STATUS_DELETED) {
                    return $this->forbiddenJson('Akun yang sudah dihapus tidak dapat diaktifkan kembali.');
                }
                if (UserRolePolicy::isSelf(session('id'), $user) || !UserRolePolicy::canManage(session('role'), $user)) {
                    return $this->forbiddenJson('Anda tidak berhak mengaktifkan akun ini.');
                }
                addToLog('Mengaktifkan pengguna '.$user->id);
                $user->status = 'Aktif';
                $user->deleted_at = null;
                $user->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                if (UserRolePolicy::isSelf(session('id'), $user)) {
                    return $this->forbiddenJson('Akun sendiri tidak dapat dihapus.');
                }
                if (in_array($user->role, UserRolePolicy::ADMIN_ROLES, true)) {
                    // Admin accounts are only deactivated, so their audit trail stays.
                    return $this->forbiddenJson('Akun Admin/Super Admin tidak dapat dihapus, gunakan Non Aktifkan.');
                }
                if (!UserRolePolicy::canDelete(session('role'), session('id'), $user)) {
                    return $this->forbiddenJson('Anda tidak berhak menghapus akun ini.');
                }
                // Personal data, files, certificates and tickets go; the anonymised row
                // and its activity log stay for the audit trail (UU PDP).
                app(UserDataEraser::class)->anonymize($user);
                addToLog('Menghapus (anonimisasi) pengguna '.$user->id.' dengan role '.$user->role);
                return response()->json(['status' => 'OK']);
                break;

            case 'form_verification':
                $user = User::uuid($request->id);
                if (!UserRolePolicy::canManage(session('role'), $user)) {
                    abort(403);
                }
                return view('modules.management.user.'.$action, compact('user'));
                break;

            case 'verification':
                $request->validate([
                    'status' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $user = User::uuid($request->id);
                if (!UserRolePolicy::canManage(session('role'), $user) || $user->status === UserRolePolicy::STATUS_DELETED) {
                    abort(403);
                }
                if ($request->status == 'Diterima') {
                    $user->status = 'Aktif';
                    $user->deleted_at = null;
                    $user->phone_number_verified_at = date('Y-m-d H:i:s');
                    addToLog('Melakukan manual verifikasi diterima pengguna '.$user->id);
                } else {
                    $user->status = 'Tidak Aktif';
                    $user->deleted_at = date('Y-m-d H:i:s');
                    addToLog('Melakukan manual verifikasi ditolak pengguna '.$user->id);
                }
                $user->save();
                
                return redirect('management/user/index')->with('success', 'Pendaftaran '.e($user->name).' berhasil diverifikasi.');
                break;

            case 'loginAss':
                $admin_id = session('id');
                $admin_name = session('name');
                $id = getDecryptId($request->id);
                $user = User::uuid($id);
                if (!UserRolePolicy::canImpersonate(session('id'), $user)) {
                    return $this->forbiddenJson('Login sebagai hanya diizinkan untuk akun Peserta.');
                }
                $user->last_login_at = date('Y-m-d H:i:s');
                $user->save();
                addToLog('Mulai login sebagai pengguna '.$user->id.' ('.$user->role.')');
                LoginController::putSession($user);
                session(['admin_id' => $admin_id]);
                session(['admin_name' => $admin_name]);
                // Random, session-only secret required by "Back Login User" (LoginController@loginAss).
                session(['impersonation_token' => Str::random(64)]);
                
                return response()->json(['status' => 'OK']);
                break;

            case 'export':
                // Akun Super Admin hanya terlihat oleh sesama Super Admin.
                $items = DB::table('users')
                    ->when(!isSuperAdmin(), fn ($query) => $query->where('role', '!=', UserRolePolicy::SUPER_ADMIN))
                    ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', UserRolePolicy::STATUS_DELETED))
                    ->orderBy('created_at', 'desc')->get();
                $export = new DataUserExport($items);
                return Excel::download($export, 'Data User Pengguna - '.date('YmdHis').'.xlsx');
                break;

            default:
                abort(404);
                break;
        }
    }

    /**
     * Issued certificates: main enrolments not deleted, status Selesai with a
     * number (same rule as the certificate download and the certificate export).
     */
    private function issuedCertificates()
    {
        return DB::table('course_users as cert')
            ->whereNull('cert.deleted_at')
            ->whereNull('cert.course_user_id')
            ->where('cert.status', 'Selesai')
            ->whereNotNull('cert.certificate_number');
    }
}
