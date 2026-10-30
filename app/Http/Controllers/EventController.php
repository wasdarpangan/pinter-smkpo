<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use Carbon\Carbon;

class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        switch ($action) {
            case 'index':
                $data = [];
                $items = Event::whereNull('deleted_at')->orderBy('start_date', 'desc')->get()->toArray();
                foreach ($items as $item) {
                    if (!$item['start_date']) continue;
                    $end_date = $item['end_date'] ?: $item['start_date'];
                    $data[] = [
                        'title' => $item['title'],
                        'start' => $item['start_date'],
                        // Kegiatan sehari penuh: FullCalendar membaca "end" secara eksklusif.
                        'end' => Carbon::parse($end_date)->addDay()->format('Y-m-d'),
                        'allDay' => true,
                        'extendedProps' => [
                            'description' => $item['description'],
                            'category' => $item['category'],
                            'start_date' => $item['start_date'],
                            'end_date' => $end_date,
                        ],
                    ];
                }
                return view('modules.event.'.$action, compact('data'));
                break;
            
            default:
                abort(404);
                break;
        }
    }
}
