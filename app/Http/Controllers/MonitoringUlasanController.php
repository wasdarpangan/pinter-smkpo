<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringUlasanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action = null)
    {
        switch ($action) {
            case 'index':
                if (!isAdmin()) abort(403);
                $title = getSearchText($request->title);
                $name = getSearchText($request->name);
                $rating = getSearchText($request->rating);
                $limit = $request->limit ?? 10;
                $q = ""; $qb = [];
                if ($title) { $q .= " and c.title ilike ?"; $qb[] = getLikePattern($title); }
                if ($name) { $q .= " and u.name ilike ?"; $qb[] = getLikePattern($name); }
                if ($rating) { $q .= " and cast(cu.rating as text) ilike ?"; $qb[] = getLikePattern($rating); }

                $list = [];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $limit = getPageLimit($limit, $list['limit']);

                $items = DB::table('course_users as cu')
                    ->join('courses as c', 'c.id', '=', 'cu.course_id')
                    ->join('users as u', 'u.id', '=', 'cu.user_id')
                    ->whereRaw('cu.deleted_at is null and cu.feedback is not null'.$q, $qb)
                    ->select('cu.id', 'c.title', 'u.name as user_name', 'cu.rating', 'cu.course_id')
                    ->orderBy('cu.created_at', 'desc')
                    ->paginate($limit);

                $param = [
                    'title' => $title,
                    'name' => $name,
                    'rating' => $rating,
                    'limit' => $limit
                ];
                return view('modules.monitoring.ulasan.index', compact('items', 'param', 'list'));
                break;

            case 'export':
                if (!isAdmin()) abort(403);
                $title = getSearchText($request->title);
                $name = getSearchText($request->name);
                $rating = getSearchText($request->rating);
                $q = ""; $qb = [];
                if ($title) { $q .= " and c.title ilike ?"; $qb[] = getLikePattern($title); }
                if ($name) { $q .= " and u.name ilike ?"; $qb[] = getLikePattern($name); }
                if ($rating) { $q .= " and cast(cu.rating as text) ilike ?"; $qb[] = getLikePattern($rating); }

                $items = DB::table('course_users as cu')
                    ->join('courses as c', 'c.id', '=', 'cu.course_id')
                    ->join('users as u', 'u.id', '=', 'cu.user_id')
                    ->whereRaw('cu.deleted_at is null and cu.feedback is not null'.$q, $qb)
                    ->select([
                        'cu.id',
                        'c.title as judul_pelatihan',
                        'u.name as nama_peserta',
                        'u.type as jenis_user',
                        'u.email',
                        'u.company_name as perusahaan',
                        'cu.rating',
                        'cu.feedback',
                        'cu.created_at',
                        'u.status as status_akun',
                    ])
                    ->orderBy('cu.created_at', 'desc')
                    ->get();

                // Fetch survey ratings for each ulasan
                foreach ($items as $item) {
                    $item->survey_ratings = DB::table('course_user_surveys as cus')
                        ->join('surveys as s', 's.id', '=', 'cus.survey_id')
                        ->where('cus.course_user_id', $item->id)
                        ->select('s.label', 'cus.poin')
                        ->get();
                }

                $filename = 'Export_Ulasan_'.date('Ymd_His').'.xlsx';
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\Ulasan\DataUlasanExport($items), $filename);
                break;

            case 'detail':
                if (!isAdmin()) abort(403);
                $id = $request->id;
                $ulasan = DB::table('course_users as cu')
                    ->join('courses as c', 'c.id', '=', 'cu.course_id')
                    ->join('users as u', 'u.id', '=', 'cu.user_id')
                    ->where('cu.id', $id)
                    ->whereNull('cu.deleted_at')
                    ->whereNotNull('cu.feedback')
                    ->select('cu.id', 'c.title', 'u.name as user_name', 'cu.rating', 'cu.feedback', 'cu.created_at')
                    ->first();
                if (!$ulasan) {
                    return back()->with('failed', 'Data ulasan tidak ditemukan');
                }
                $survey_ratings = DB::table('course_user_surveys as cus')
                    ->join('surveys as s', 's.id', '=', 'cus.survey_id')
                    ->where('cus.course_user_id', $id)
                    ->select('s.label', 'cus.poin')
                    ->get();
                return view('modules.monitoring.ulasan.detail', compact('ulasan', 'survey_ratings'));
                break;
            default:
                abort(404);
                break;
        }
    }
}
