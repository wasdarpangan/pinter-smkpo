<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Support\EventCategory;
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
                            // Tanggal selesai inklusif, untuk tampilan periode dan agenda.
                            'end_date' => $end_date,
                            // Hanya untuk tampilan: kunci filter dan warna kategori.
                            'category_key' => EventCategory::key($item['category']),
                            'tone' => EventCategory::tone($item['category']),
                        ],
                    ];
                }
                $categories = EventCategory::chips(array_column($data, 'extendedProps'));
                // "Hari ini" mengikuti zona waktu aplikasi, bukan jam perangkat user.
                $now = now(config('app.timezone'));
                $today = $now->toDateString();
                $todayLabel = $now->copy()->locale('id')->translatedFormat('l, j M Y');
                $timezoneLabel = self::timezoneLabel($now);
                return view('modules.event.'.$action, compact('data', 'categories', 'today', 'todayLabel', 'timezoneLabel'));
                break;
            
            default:
                abort(404);
                break;
        }
    }

    /**
     * Label zona waktu untuk "Hari ini" di Kalender Acara, mis. "WIB (UTC+7)".
     * Zona Indonesia memakai singkatan resmi; zona lain memakai namanya.
     */
    public static function timezoneLabel(Carbon $now): string
    {
        $names = [
            'Asia/Jakarta' => 'WIB',
            'Asia/Pontianak' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
        ];
        $seconds = $now->getOffset();
        $offset = 'UTC'.($seconds < 0 ? '-' : '+').intdiv(abs($seconds), 3600);
        if (abs($seconds) % 3600) {
            $offset .= ':'.sprintf('%02d', intdiv(abs($seconds) % 3600, 60));
        }
        $name = $names[$now->getTimezone()->getName()] ?? $now->getTimezone()->getName();

        return $name.' ('.$offset.')';
    }
}
