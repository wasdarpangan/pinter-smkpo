<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;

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
                foreach ($items as $key => $item) {
                    $data[$key]['title'] = $item['title'];
                    $data[$key]['start'] = $item['start_date'].'T02:00:00';
                    $data[$key]['end'] = $item['end_date'].'T24:00:00';
                }
                return view('modules.event.'.$action, compact('data'));
                break;
            
            default:
                abort(404);
                break;
        }
    }
}
