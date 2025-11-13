<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Models\Sharing;
use DB;

class FileSmkpoController extends Controller
{

    public function index()
    {
        //$data = Sharing::whereNull('deleted_at')->whereNotNull('file')->orderBy('created_at','asc')->get();
        $data = Sharing::whereNull('deleted_at')->whereNull('parent_id')->get();

        return view('file_sharing',compact('data'));
    }

    public function view(Request $request){
        if (!Str::isUuid($request->id)) {
            abort(404);
        }
        $data = Sharing::where('id',$request->id)->whereNull('deleted_at')->first();
        if(empty($data)){
            abort(404);
        }
        
        $folder = Sharing::whereNull('deleted_at')->where('parent_id',$data->id)->whereRaw('file is null')->get();
        $file = Sharing::whereNull('deleted_at')->where('parent_id',$data->id)->whereRaw('file is not null')->get();

        return view('view_sharing',compact('data','folder','file'));
    }

    public function download(Request $request){
        if (!Str::isUuid($request->id)) {
            abort(404);
        }
        $data = Sharing::where('id',$request->id)->whereNull('deleted_at')->first();
        if(empty($data)){
            abort(404);
        }
        $path = storage_path('app/public/'.$data->file); // Sesuaikan dengan lokasi file
        if (!file_exists($path)) {
            abort(404);
        }
        return response()->download($path, basename($path), [
            'Content-Type' => mime_content_type($path),
        ]);
    }

    public function preview(Request $request) {
        if (!Str::isUuid($request->id)) {
            abort(404);
        }
        $data = Sharing::where('id', $request->id)->whereNull('deleted_at')->first();
        if (empty($data) || empty($data->file)) {
            abort(404);
        }
        $path = storage_path('app/public/' . $data->file);
        if (!file_exists($path)) {
            abort(404);
        }
        $mime = mime_content_type($path);
        // $disposition = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif']) ? 'inline' : 'attachment';
        $inlineTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'video/mp4',
            'video/webm',
            'video/ogg'
        ];
        $disposition = in_array($mime, $inlineTypes) ? 'inline' : 'attachment';
        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition . '; filename="' . basename($path) . '"',
        ]);
    }

}
