<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Ticket\DataTicketExport;
use App\Models\Ticket;
use App\Services\Upload\PrivateUploadFile;
use DB, Storage;

class TicketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['store', 'update', 'delete', 'update_status']);
        switch ($action) {
            case 'index':
                $param['limit'] = $request->limit ?? 10;
                $param['limit'] = getTextSanitation($param['limit']);
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);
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
                    'file_support' => uploadPolicy()->rules('ticket'),
                ], array_merge([
                    'required' => 'Wajib diisi!',
                ], uploadPolicy()->messages('file_support', 'ticket')));

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    if ($request->hasFile('file_support')) {
                        $scanFile = scanFileForBackdoors($request->file('file_support')->getRealPath());
                        if (!empty($scanFile)) {
                            return back()->with('failed', 'File ditolak karena berisi konten yang tidak diizinkan.')->withInput();
                        }

                        // Signature, size and script checks are done by the validation rules (AllowedUpload).

                        $uploaded = $request->file('file_support');
                        $extension = $uploaded->getClientOriginalExtension();

                        $filename = Str::uuid()->toString().'.'.$extension;
                        // Private disk, served by PrivateFileController (creator and admins).
                        $destinationPath = app(PrivateUploadFile::class)->store(PrivateUploadFile::TICKET, $uploaded, $filename);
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
                    return redirect('ticket/index')->with('success', 'Tiket Pelaporan <b>'.e($data->subject).'</b> berhasil dibuat.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = $this->ownTicket($request->id);
                $title = 'Ubah';
                return view('modules.ticket.create', compact('data', 'action', 'title'));
                break;

            case 'update':
                $data = $this->ownTicket($request->id);
                $request->validate([
                    'subject' => 'required|max:255',
                    'description' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $uploaded = null;
                if ($request->hasFile('file_support')) {
                    $request->validate([
                        'file_support' => uploadPolicy()->rules('ticket'),
                    ], uploadPolicy()->messages('file_support', 'ticket'));

                    $scanFile = scanFileForBackdoors($request->file('file_support')->getRealPath());
                    if (!empty($scanFile)) {
                        return back()->with('failed', 'File ditolak karena berisi konten yang tidak diizinkan.')->withInput();
                    }

                    // Signature, size and script checks are done by the validation rules (AllowedUpload).
                    $uploaded = $request->file('file_support');
                }

                // A replaced attachment is removed only after the ticket is saved: if storing
                // the new file or saving the ticket fails, the old attachment stays usable and
                // the new file is cleaned up.
                $files = app(PrivateUploadFile::class);
                $previousFile = $data->file_support;
                $newFile = null;

                DB::beginTransaction();
                try {
                    if ($uploaded) {
                        $filename = Str::uuid()->toString().'.'.$uploaded->getClientOriginalExtension();
                        $newFile = $files->storeOrFail(PrivateUploadFile::TICKET, $uploaded, $filename);
                        $data->file_support = $newFile;
                    }

                    $data->subject = getTextSanitation($request->subject);
                    $data->description = getTextSanitation($request->description);
                    $data->save();
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    discardStoredFile($newFile, [$files, 'delete']);
                    return back()->with('failed', 'Error proccess.')->withInput();
                }

                if ($newFile && $previousFile !== $newFile) {
                    discardStoredFile($previousFile, [$files, 'delete']);
                }
                return redirect('ticket/index')->with('success', 'Tiket Pelaporan <b>'.e($data->subject).'</b> berhasil diperbarui.');
                break;

            case 'delete':
                $data = $this->ownTicket(getDecryptIdOrNull($request->id));
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'list':
                if (!isAdmin()) abort(403);

                $param['code'] = getSearchText($request->code);
                $param['subject'] = getSearchText($request->subject);
                $param['description'] = getSearchText($request->description);
                $param['status'] = $request->status ?? 'ALL';
                $param['respond'] = getSearchText($request->respond);
                $param['limit'] = $request->limit ?? 10;

                $param['status'] = getTextSanitation($param['status']);
                $param['limit'] = getTextSanitation($param['limit']);
                
                $list['status'] = ['ALL' => 'ALL'] + Ticket::statusOptions();
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['code']) { $q .= " and code ilike ?"; $qb[] = getLikePattern($param['code']); }
                if ($param['subject']) { $q .= " and subject ilike ?"; $qb[] = getLikePattern($param['subject']); }
                if ($param['description']) { $q .= " and description ilike ?"; $qb[] = getLikePattern($param['description']); }
                if ($param['status'] != 'ALL') { $q .= " and status=?"; $qb[] = $param['status']; }
                if ($param['respond']) { $q .= " and respond ilike ?"; $qb[] = getLikePattern($param['respond']); }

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
                    'status' => ['required', Rule::in(Ticket::STATUSES)],
                ], [
                    'required' => 'Wajib diisi!',
                    'status.in' => 'Status tidak valid.',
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
                    return redirect('ticket/list')->with('success', 'Tiket Pelaporan <b>'.e($data->subject).'</b> berhasil ubah statusnya.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'export':
                if (!isAdmin()) abort(403);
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

    /**
     * Ticket of the logged-in user that is not deleted. Edit, update and delete
     * are for the creator only; Admin/Super Admin are no exception and manage
     * other users' tickets through edit_status/update_status. Any other ticket
     * is a 404, so the response does not tell whether the ID exists.
     */
    private function ownTicket($id): Ticket
    {
        return Ticket::whereNull('deleted_at')->where('user_id', session('id'))->uuid($id);
    }
}
