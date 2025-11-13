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
                $title = $request->title ?? null;
                $name = $request->name ?? null;
                $rating = $request->rating ?? null;
                $limit = $request->limit ?? 10;
                $q = "";
                if ($title) $q .= " and c.title ilike '%".$title."%'";
                if ($name) $q .= " and u.name ilike '%".$name."%'";
                if ($rating) $q .= " and cast(cu.rating as text) ilike '%".$rating."%'";

                $list = [];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];

                $items = DB::table('course_users as cu')
                    ->join('courses as c', 'c.id', '=', 'cu.course_id')
                    ->join('users as u', 'u.id', '=', 'cu.user_id')
                    ->whereRaw('cu.deleted_at is null and cu.feedback is not null'.$q)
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
                $title = $request->title ?? null;
                $name = $request->name ?? null;
                $rating = $request->rating ?? null;
                $q = "";
                if ($title) $q .= " and c.title ilike '%".$title."%'";
                if ($name) $q .= " and u.name ilike '%".$name."%'";
                if ($rating) $q .= " and cu.rating = '".$rating."'";

                $items = DB::table('course_users as cu')
                    ->join('courses as c', 'c.id', '=', 'cu.course_id')
                    ->join('users as u', 'u.id', '=', 'cu.user_id')
                    ->whereRaw('cu.deleted_at is null and cu.feedback is not null'.$q)
                    ->select('c.title as judul_pelatihan', 'u.name as nama_peserta', 'cu.rating', 'cu.feedback')
                    ->orderBy('cu.created_at', 'desc')
                    ->get();

                $exportData = [];
                foreach ($items as $item) {
                    $exportData[] = [
                        'Judul Pelatihan' => $item->judul_pelatihan,
                        'Nama Peserta' => $item->nama_peserta,
                        'Rating' => $item->rating,
                        'Ulasan' => $item->feedback,
                    ];
                }

                $filename = 'Export_Ulasan_'.date('Ymd_His').'.xlsx';
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\GenericArrayExport($exportData), $filename);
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
                return view('modules.monitoring.ulasan.detail', compact('ulasan'));
                break;
            default:
                abort(404);
                break;
        }
    }
}
