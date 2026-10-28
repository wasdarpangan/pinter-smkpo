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
                
                $list['role'] = ['All' => 'Semua', 'Admin' => 'Admin', 'Peserta' => 'Peserta'];
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Pengajuan' => 'Pengajuan', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];

                $q = "";

                try {
                    $users = LogActivity::with(['user', 'admin'])->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.setting.log.'.$action, compact('users', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('setting/log/index');
                }
                break;

        }
    }

    public function app(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                return view('modules.setting.app.'.$action, compact('data'));            
                break;
            case 'update':
                $request->validate([                    
                    'name' => 'required|max:255',                    
                    'manual_book' => 'mimes:PDF,Pdf,pdf|max:2048',
                    'logo' => 'mimes:png,jpg,jpeg|max:500'
                ], [
                    'required' => 'Wajib diisi!',                    
                    'manual_book.mimes' => 'Format file wajib PDF!',
                    'manual_book.max' => 'Ukuran file maksimal 2MB!',
                    'logo.mimes' => 'Format file wajib PDF!',
                    'logo.max' => 'Ukuran file maksimal 500KB!'
                ]);

                $data = Apps::uuid($request->id);
                $data->name = $request->name;
                $data->host_mail = $request->host_mail;
                $data->user_mail = $request->user_mail;
                $data->password_mail = $request->password_mail;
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

                return redirect('setting/app/index')->with('success', 'Config berhasil di perbarui.');
                break;
                
            default:
                abort(404);
                break;
        }
    }

    public function watzap(Request $request, $action=null){
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['update']);
        switch ($action) {
            case 'index':                                
                $data = Apps::first();
                return view('modules.setting.watzap.'.$action, compact('data'));            
                break;
            case 'update':
                $request->validate([                    
                    'api_key_watzap' => 'required|max:255',
                    'number_key_watzap' => 'required|max:255',                                        
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $data = Apps::uuid($request->id);
                $data->api_key_watzap = $request->api_key_watzap;
                $data->number_key_watzap = $request->number_key_watzap;

                addToLog('Merubah data konfigurasi whatsapp');
                $data->save();

                return redirect('setting/watzap/index')->with('success', 'Whatsapp berhasil di perbarui.');
                break;
            case 'info':
                    $curl = curl_init();            
                    $url = getUrlEndPointWhatsapp().'/checking_key';
                    $datas = array(
                        'api_key' => $request->token
                    );
            
                    $payload = json_encode($datas);
            
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => $url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
                        CURLOPT_TIMEOUT => config('services.http.timeout'),
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => $payload,
                        CURLOPT_HTTPHEADER => array(
                            'Content-Type: application/json'
                        ),
                    ));
            
                    $response = curl_exec($curl);
            
                    curl_close($curl);
            
                    $result = json_decode($response, true);
            
                    return $result;
                break;
            default:
                abort(404);
                break;
        }
    }
}