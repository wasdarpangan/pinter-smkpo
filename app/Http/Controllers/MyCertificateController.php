<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CourseUser;

class MyCertificateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        switch ($action) {
            case 'index':
                $items = CourseUser::with(['course'])->whereNull('deleted_at')->where('user_id', session('id'))->where('certificate', true)->orderBy('created_at', 'desc')->get();
                return view('modules.mycertificate.'.$action, compact('items'));
                break;
            
            default:
                abort(404);
                break;
        }
    }
}
