<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Ticket\DataTicketExport;
use App\Models\Ticket;
use DB, Storage;

class TicketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        // if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'delete', 'update_status']);
        switch ($action) {
            case 'index':
                $param['limit'] = $request->limit ?? 10;
                $param['limit'] = getTextSanitation($param['limit']);
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                try {
                    $items = Ticket::whereNull('deleted_at')->where('user_id', session('id'))->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.ticket.'.$action, compact('items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('ticket/index');
                }
                break;

            case 'create':
                $data = null;
                $title = 'Buat';
                return view('modules.ticket.'.$action, compact('action', 'title', 'data'));
                break;

            case 'store':
                $request->validate([
                    'subject' => 'required|max:255',
                    'description' => 'required',
                    'file_support' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG,pdf,PDF|max:5120',
                ], [
                    'required' => 'Wajib diisi!',
                    'file_support.mimes' => 'Format file wajib pdf/jpg/jpeg/png!',
                    'file_support.max' => 'Ukuran file maksimal 5 MB!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    if ($request->hasFile('file_support')) {
                        $scanFile = scanFileForBackdoors($request->file('file_support')->getRealPath());
                        if (!empty($scanFile)) {
                            return back()->with('failed', 'File contains malicious content, mohon menggunakan File Pendukung yang benar!')->withInput();
                        }

                        // check byte
                        $byte = magicBytes($request->file('file_support')->getRealPath());
                        if(empty($byte)){
                            return back()->with('failed', 'Mohon menggunakan file yang benar!')->withInput();
                            break;
                        }

                        $uploaded = $request->file('file_support');
                        $extension = $uploaded->getClientOriginalExtension();

                        $filename = Str::uuid()->toString().'.'.$extension;
                        $destinationPath = 'ticket/fs/'.$filename;

                        Storage::put($destinationPath, file_get_contents($request->file('file_support')->getRealPath()));
                    } else {
                        return back()->with('failed', 'Tidak ada file pendukung yang diunggah!')->withInput();
                    }

                    do {
                        $string = Str::uuid()->toString();
                        $string = explode('-', $string);
                        $code = strtoupper($string[0]);
                        $exist = Ticket::where('code', $code)->exists();
                    } while ($exist);

                    $data = Ticket::create([
                        'user_id' => session('id'),
                        'code' => $code,
                        'subject' => getTextSanitation($request->subject),
                        'description' => getTextSanitation($request->description),
                        'file_support' => $destinationPath,
                        'status' => 'OPEN',
                    ]);
                    DB::commit();
                    return redirect('ticket/index')->with('success', 'Tiket Pelaporan <b>'.$data->subject.'</b> berhasil dibuat.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Ticket::uuid($request->id);
                $title = 'Ubah';
                return view('modules.ticket.create', compact('data', 'action', 'title'));
                break;

            case 'update':
                $data = Ticket::uuid($request->id);
                $request->validate([
                    'subject' => 'required|max:255',
                    'description' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    if ($request->hasFile('file_support')) {
                        $request->validate([
                            'file_support' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG,pdf,PDF|max:5120',
                        ], [
                            'required' => 'Wajib diisi!',
                            'file_support.mimes' => 'Format file wajib pdf/jpg/jpeg/png!',
                            'file_support.max' => 'Ukuran file maksimal 5 MB!',
                        ]);

                        $scanFile = scanFileForBackdoors($request->file('file_support')->getRealPath());
                        if (!empty($scanFile)) {
                            return back()->with('failed', 'File contains malicious content, mohon menggunakan File Pendukung yang benar!')->withInput();
                        }

                        // check byte
                        $byte = magicBytes($request->file('file_support')->getRealPath());
                        if(empty($byte)){
                            return back()->with('failed', 'Mohon menggunakan file yang benar!')->withInput();
                            break;
                        }

                        if ($data->file_support) {
                            $filepath = $data->file_support;
                            $file_exist = Storage::exists($filepath);
                            if ($file_exist) {
                                Storage::delete($filepath);
                            }  
                        }

                        $uploaded = $request->file('file_support');
                        $extension = $uploaded->getClientOriginalExtension();

                        $filename = Str::uuid()->toString().'.'.$extension;
                        $destinationPath = 'ticket/fs/'.$filename;

                        Storage::put($destinationPath, file_get_contents($request->file('file_support')->getRealPath()));

                        $data->file_support = $destinationPath;
                    }

                    $data->subject = getTextSanitation($request->subject);
                    $data->description = getTextSanitation($request->description);
                    $data->save();
                    DB::commit();
                    return redirect('ticket/index')->with('success', 'Tiket Pelaporan <b>'.$data->subject.'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Ticket::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'list':
                if (!isAdmin()) abort(403);

                $param['code'] = $request->code ?? null;
                $param['subject'] = $request->subject ?? null;
                $param['description'] = $request->description ?? null;
                $param['status'] = $request->status ?? 'ALL';
                $param['respond'] = $request->respond ?? null;
                $param['limit'] = $request->limit ?? 10;

                $param['code'] = getTextSanitation($param['code']);
                $param['subject'] = getTextSanitation($param['subject']);
                $param['description'] = getTextSanitation($param['description']);
                $param['status'] = getTextSanitation($param['status']);
                $param['respond'] = getTextSanitation($param['respond']);
                $param['limit'] = getTextSanitation($param['limit']);
                
                $list['status'] = ['ALL' => 'ALL', 'OPEN' => 'OPEN', 'ON_PROCESS' => 'ON_PROCESS', 'DONE' => 'DONE'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];

                $q = ""; $qb = [];
                if ($param['code']) { $q .= " and code ilike ?"; $qb[] = '%'.$param['code'].'%'; }
                if ($param['subject']) { $q .= " and subject ilike ?"; $qb[] = '%'.$param['subject'].'%'; }
                if ($param['description']) { $q .= " and description ilike ?"; $qb[] = '%'.$param['description'].'%'; }
                if ($param['status'] != 'ALL') { $q .= " and status=?"; $qb[] = $param['status']; }
                if ($param['respond']) { $q .= " and respond ilike ?"; $qb[] = '%'.$param['respond'].'%'; }

                try {
                    $items = Ticket::whereRaw("deleted_at is null".$q, $qb)->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.ticket.'.$action, compact('items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('ticket/list');
                }
                break;

            case 'edit_status':
                if (!isAdmin()) abort(403);
                $data = Ticket::uuid($request->id);
                return view('modules.ticket.'.$action, compact('data'));
                break;

            case 'update_status':
                if (!isAdmin()) abort(403);
                $data = Ticket::uuid($request->id);
                $request->validate([
                    'status' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data->status = getTextSanitation($request->status);
                    $data->respond = getTextSanitation($request->respond);
                    if ($request->status == 'OPEN') {
                        $data->respond_at = null;
                        $data->admin_id = null;
                    } else {
                        $data->respond_at = date('Y-m-d H:i:s');
                        $data->admin_id = session('id');
                    }
                    $data->save();
                    DB::commit();
                    return redirect('ticket/list')->with('success', 'Tiket Pelaporan <b>'.$data->subject.'</b> berhasil ubah statusnya.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'export':
                $items = DB::table('tickets as t')
                    ->leftJoin('users as u', 'u.id', '=', 't.user_id')
                    ->leftJoin('users as a', 'a.id', '=', 't.admin_id')
                    ->whereNull('t.deleted_at')
                    ->selectRaw("t.*, u.name as user_name, a.name as admin_name")
                    ->orderBy('t.created_at')
                    ->get();
                $export = new DataTicketExport($items);
                return Excel::download($export, 'Data Tiket Pelaporan - '.date('YmdHis').'.xlsx');
                break;

            default:
                abort(404);
                break;
        }
    }
}
