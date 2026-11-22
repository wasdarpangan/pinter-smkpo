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
use App\Services\Sharing\InformationLibrary;
use App\Services\Storage\FileQuarantine;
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

                // Same visibility as the Pusat Informasi page: an entry counts only when it and
                // every folder above it are active. Public = category 1; every other value counts
                // as Private, like the Public/Private badge in the document lists, so
                // documents = public + private also holds for old rows saved with other values.
                $library = InformationLibrary::load();
                $libraryStats = $library->stats();
                $public = 0;
                foreach (array_chunk($library->documentIds(), 500) as $chunk) {
                    $public += Sharing::whereIn('id', $chunk)->where('category', 1)->count();
                }
                $stats = [
                    'documents' => $libraryStats['documents'],
                    'public' => $public,
                    'private' => $libraryStats['documents'] - $public,
                    'folders' => $libraryStats['folders'],
                ];

                return view('modules.sharing.dashboard.'.$action, compact('data', 'stats'));
            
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
                    // 1 = Public, 0 = Private (the only two options of the form).
                    'category' => 'required|integer|in:0,1',
                ], [
                    'required' => 'Wajib diisi!',
                    'category.integer' => 'Pilih Public atau Private.',
                    'category.in' => 'Pilih Public atau Private.',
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
                    // 1 = Public, 0 = Private (the only two options of the form).
                    'category' => 'required|integer|in:0,1',
                ], [
                    'required' => 'Wajib diisi!',
                    'category.integer' => 'Pilih Public atau Private.',
                    'category.in' => 'Pilih Public atau Private.',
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
                // A folder below a deleted folder is gone too (same rule as the Pusat Informasi page).
                if (InformationLibrary::load()->folder($categori->id) === null) {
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

                // The folder (or a folder above it) may have been deleted while the file
                // was being stored: undo the upload so no public file is left behind.
                if (InformationLibrary::load()->folder($categori->id) === null) {
                    $save->deleted_at = date('Y-m-d H:i:s');
                    $save->save();
                    app(FileQuarantine::class)->blockPublicFile($save->file, 'sharing_document', $save->id);

                    return response()->json([
                        'success' => false,
                        'message' => 'Folder sudah dihapus. File tidak disimpan.',
                    ], 409);
                }

                return response()->json(['success'=>true,'id'=>$save->id,'title'=>$save->title,'path'=>$save->file]);
                break;
            case 'delete_file':
                $data = Sharing::uuid($request->id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();

                // The old /storage URL of a deleted file answers 404 (file moved to quarantine).
                app(FileQuarantine::class)->blockPublicFile($data->file, 'sharing_document', $data->id);

                return response()->json(['success'=>true]);
                break;
            case 'destroy-category':
            case 'destroy-category-parent':
                $id = getDecryptId($request->id);
                $data = Sharing::uuid($id);
                $this->deleteWithContents($data);
                return response()->json(['status' => 'OK']);
                break;
            default:
                abort(404);                                
                break;

        }
    }

    /**
     * Delete a folder together with everything below it (sub folders included).
     * Every folder below is walked, also folders deleted earlier, so active
     * documents left inside them are caught. Active rows are marked deleted in
     * one transaction; afterwards their public files are moved to quarantine
     * like delete_file, so the old /storage URLs answer 404. The walk is repeated
     * until nothing active is found, which catches an upload that was saved
     * while the delete ran (upload checks the folder again after saving).
     * A file that cannot be moved does not undo the delete (FileQuarantine
     * reports it and files:purge-deleted picks it up later).
     */
    private function deleteWithContents(Sharing $folder): void
    {
        $quarantine = app(FileQuarantine::class);
        $first = [];
        if (is_null($folder->deleted_at)) {
            $first[$folder->id] = $folder->file ?: null;
        }

        for ($round = 0; $round < 5; $round++) {
            $active = $first + $this->activeContents($folder->id);
            $first = [];
            if (!$active) {
                break;
            }
            $now = date('Y-m-d H:i:s');
            DB::transaction(function () use ($active, $now) {
                foreach (array_chunk(array_keys($active), 500) as $chunk) {
                    Sharing::whereIn('id', $chunk)->whereNull('deleted_at')->update([
                        'deleted_at' => $now,
                        'updated_by' => session('id'),
                    ]);
                }
            });
            foreach ($active as $id => $file) {
                if ($file) {
                    $quarantine->blockPublicFile($file, 'sharing_document', $id);
                }
            }
        }
    }

    /**
     * Active entries anywhere below a folder, also below folders that are
     * already deleted.
     *
     * @return array<string, string|null> id => file path (null for a folder)
     */
    private function activeContents(string $folderId): array
    {
        $active = [];
        $seen = [$folderId => true];
        $level = [$folderId];
        while ($level) {
            $children = Sharing::whereIn('parent_id', $level)->get(['id', 'file', 'deleted_at']);
            $level = [];
            foreach ($children as $child) {
                if (isset($seen[$child->id])) {
                    continue;
                }
                $seen[$child->id] = true;
                if (is_null($child->deleted_at)) {
                    $active[$child->id] = $child->file ?: null;
                }
                if (empty($child->file)) {
                    $level[] = $child->id;
                }
            }
        }

        return $active;
    }
}
