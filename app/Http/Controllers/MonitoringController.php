<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use App\Models\CourseUser;
use App\Services\Exam\PostTestPolicy;
use App\Services\Learning\Recertification;
use App\Exports\Certificate\DataCertificateExport;
use Maatwebsite\Excel\Facades\Excel;
use DB;

class MonitoringController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function course(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['delete']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['name'] = getSearchText($request->name);
                $param['certificate_number'] = getSearchText($request->certificate_number);
                $param['status'] = $request->status ?? 'Semua';
                $param['limit'] = $request->limit ?? 10;
                
                $list['status'] = DB::table('course_users')->whereNull('deleted_at')->whereNull('course_user_id')->select('status')->orderBy('status')->groupBy('status')->pluck('status', 'status')->toArray();
                $list['status']['Semua'] = 'Semua';
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['title']) { $q .= " and c.title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['name']) { $q .= " and u.name ilike ?"; $qb[] = getLikePattern($param['name']); }
                // Search only: the number is not a column of the table.
                if ($param['certificate_number']) { $q .= " and cu.certificate_number ilike ?"; $qb[] = getLikePattern($param['certificate_number']); }
                if ($param['status'] != 'Semua') { $q .= " and cu.status=?"; $qb[] = $param['status']; }

                try {
                    $items = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->join('users as u', 'u.id', '=', 'cu.user_id')
                        ->whereRaw("cu.deleted_at is null and cu.course_user_id is null".$q, $qb)
                        ->selectRaw("cu.*, c.title, u.name")
                        ->orderBy('cu.created_at', 'desc')
                        ->paginate($param['limit']);
                    return view('modules.monitoring.course.'.$action, compact('items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('monitoring/course/index');
                }
                break;

            case 'detail':
                $data = CourseUser::with(['course', 'user'])->uuid($request->id);
                // Post Test attempts of the current round: failures so far, plus the passing one.
                $attempts = [
                    'done' => (int) $data->not_pass + ($data->exam_result_post === 'Lulus' ? 1 : 0),
                    'max' => PostTestPolicy::maxRetry($data) + 1,
                ];
                $recert = Recertification::state($data);
                return view('modules.monitoring.course.'.$action, compact('data', 'attempts', 'recert'));
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = CourseUser::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'certificate_export':
                // Get all course-user records with certificate issued, including related course and user data, ordered by creation date (newest first)
                $items = CourseUser::with(['course', 'user'])
                    ->whereNull('deleted_at')
                    ->where('certificate', true)
                    ->orderBy('created_at', 'desc')
                    ->get();
                $export = new DataCertificateExport($items);
                return Excel::download($export, 'Daftar Sertifikat Yang Diterbitkan - '.date('YmdHis').'.xlsx');
                break;

            default:
                abort(404);
                break;
        }
    }
}
