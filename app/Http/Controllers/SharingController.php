<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use App\Models\User;
use App\Models\Roles;
use App\Models\Sharing;
use DB, Storage, Log;

class SharingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function dashboard(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        switch ($action) {
            case 'index':
                $data = Sharing::whereNull('deleted_at')->whereNull('parent_id')->get();

                return view('modules.sharing.dashboard.'.$action, compact('data'));
            
                break;
            default:
                abort(404);
                break;
        }
    }

    public function document(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store-category', 'update-category', 'upload', 'delete_file', 'destroy-category', 'destroy-category-parent']);
        switch ($action) {
            case 'index':
                $data = Sharing::whereNull('deleted_at')->whereNull('parent_id')->get();
                return view('modules.sharing.document.'.$action, compact('data'));
            
                break;
            case 'view':
                $category = Sharing::uuid($request->id);
                $title = 'Dokumen '.$category->title;

                $data = Sharing::whereNull('deleted_at')->where('parent_id',$request->id)->whereRaw('file is null')->get();
                $file = Sharing::whereNull('deleted_at')->where('parent_id',$request->id)->whereRaw('file is not null')->get();
                return view('modules.sharing.document.'.$action, compact('data','title','category','file'));
            
                break;
            case 'category':
                $list['category'] = [1 => 'Public',0=>'Private'];
                $title = 'Tambah';
                $parent_id = !empty($request->id) ? $request->id : null;

                return view('modules.sharing.document.'.$action, compact('action', 'title','list','parent_id'));
                break;
            case 'edit-category':
                $list['category'] = [1 => 'Public',0=>'Private'];
                $title = 'Edit';
                $data = Sharing::uuid($request->id);

                return view('modules.sharing.document.category', compact('action', 'title','list','data'));
                break;
            case 'store-category':
                $request->validate([
                    'title' => 'required|max:500',
                    'category' => 'required|integer',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    
                    $data = Sharing::create([
                        'category' => $request->category,
                        'title' => getTextSanitation($request->title),                        
                        'created_by' => session('id'),
                        'parent_id'=>!empty($request->id) ? $request->id : null,
                        'user_id' => session('id'),
                    ]);
                    DB::commit();
                    if(!empty($request->id)){
                        return redirect('sharing/document/view?id='.$request->id)->with('success', 'Kategori Dokumen <b>'.e($data->title).'</b> berhasil disimpan.');
                    }else{
                        return redirect('sharing/document/index')->with('success', 'Kategori Dokumen <b>'.e($data->title).'</b> berhasil disimpan.');
                    }
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;
            case 'update-category':
                $request->validate([
                    'title' => 'required|max:500',
                    'category' => 'required|integer',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data = Sharing::uuid($request->id);
                    $data->title = getTextSanitation($request->title);
                    $data->category = $request->category;
                    $data->updated_by = session('id');
                    $data->save();

                    DB::commit();

                    if(!empty($data->parent_id)){
                        return redirect('sharing/document/view?id='.$data->parent_id)->with('success', 'Kategori Dokumen <b>'.e($data->title).'</b> berhasil disimpan.');
                    }else{
                        return redirect('sharing/document/index')->with('success', 'Kategori Dokumen <b>'.e($data->title).'</b> berhasil disimpan.');
                    }
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;
            case 'upload':
                $categori = Sharing::uuid($request->id);
                // Files go into a folder entry, never into another file.
                if (!empty($categori->file) || !is_null($categori->deleted_at)) {
                    abort(404);
                }

                // Same limit as Pengaturan -> Batas Upload; Dropzone checks it in the browser too.
                $policy = uploadPolicy();
                $validator = Validator::make($request->all(), ['file' => $policy->rules('sharing')], $policy->messages('file', 'sharing'));
                if ($validator->fails()) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first('file'),
                        'errors' => $validator->errors(),
                    ], 422);
                }

                $uploaded = $request->file('file');
                $extension = strtolower($uploaded->getClientOriginalExtension());
                $original = (string) pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
                $slug = Str::slug($original) ?: 'dokumen';
                // A random prefix keeps files with the same name from overwriting each other.
                $filename = Str::lower(Str::random(8)).'-'.Str::limit($slug, 150, '').'.'.$extension;
                $directory = 'sharing/'.$categori->id;
                $uploaded->storeAs($directory, $filename, 'public');

                // The title keeps the original file name; it is also the download name.
                $title = getTextSanitation(Str::limit($original, 200, '')) ?: $slug;

                $save = Sharing::create([
                    'title' => $title.'.'.$extension,
                    'format' => $extension,
                    'size' => $uploaded->getSize(),
                    'file' => $directory.'/'.$filename,
                    'created_by' => session('id'),
                    'user_id' => session('id'),
                    'category' => $categori->category,
                    'parent_id' => $categori->id
                ]);

                return response()->json(['success'=>true,'id'=>$save->id,'title'=>$save->title,'path'=>$save->file]);
                break;
            case 'delete_file':
                $data = Sharing::uuid($request->id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();

                return response()->json(['success'=>true]);
                break;
            case 'destroy-category':
                $id = getDecryptId($request->id);
                $data = Sharing::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;
            case 'destroy-category-parent':
                $id = getDecryptId($request->id);
                $data = Sharing::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;
            default:
                abort(404);                                
                break;

        }
    }
}