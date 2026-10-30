<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use App\Models\Course;
use App\Models\Event;
use App\Models\Reference;
use App\Models\Content;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Survey;
use App\Models\CourseUser;
use App\Models\CourseUserContent;
use Barryvdh\DomPDF\Facade\Pdf;
use DB, Storage;

class MasterDataController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function course(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'delete', 'certificate_update', 'publish', 'unpublish']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['description'] = getSearchText($request->description);
                $param['category'] = getSearchText($request->category);
                $param['limit'] = $request->limit ?? 10;

                $param['limit'] = getTextSanitation($param['limit']);
                
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['title']) { $q .= " and c.title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['description']) { $q .= " and c.description ilike ?"; $qb[] = getLikePattern($param['description']); }
                if ($param['category']) { $q .= " and r.label ilike ?"; $qb[] = getLikePattern($param['category']); }

                try {
                    $items = DB::table('courses as c')->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("c.deleted_at is null and c.course_id is null".$q, $qb)
                        ->selectRaw("c.*, r.label as category")
                        ->orderBy('c.order', 'desc')
                        ->paginate($param['limit']);
                    return view('modules.master.course.'.$action, compact('items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('master/course/index');
                }
                break;

            case 'create':
                $order = Course::whereNull('deleted_at')->whereNull('course_id')->max('order');
                $order++;
                $list['category'] = Reference::whereNull('deleted_at')->where('type', 'Kategori Pembelajaran')->orderBy('order')->orderBy('created_at')->pluck('label', 'id')->toArray();
                $title = 'Tambah';
                return view('modules.master.course.'.$action, compact('action', 'title', 'list', 'order'));
                break;

            case 'store':
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                    'image' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:300',
                    'category_id' => 'required',
                    'lesson_hours' => 'nullable|numeric',
                ], [
                    'required' => 'Wajib diisi!',
                    'image.mimes' => 'Format file wajib jpg/jpeg/png!',
                    'image.max' => 'Ukuran file maksimal 300 KB!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    if ($request->hasFile('image')) {

                        // check byte
                        $byte = magicBytes($request->file('image')->getRealPath());

                        if(empty($byte)){
                            return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                            break;
                        }

                        $uploaded = $request->file('image');
                        $extension = $uploaded->getClientOriginalExtension();

                        $filename = Str::uuid()->toString().'.'.$extension;
                        $destinationPath = 'course/image/'.$filename;

                        Storage::put($destinationPath, file_get_contents($request->file('image')->getRealPath()));
                    } else {
                        return back()->with('failed', 'Tidak ada image yang diunggah!')->withInput();
                    }

                    $data = Course::create([
                        'category_id' => $request->category_id,
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        'order' => $request->order,
                        'image' => $destinationPath,
                        'type' => $request->type,
                        'lesson_hours' => ($request->type=='One') ? $request->lesson_hours : null,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/index')->with('success', 'Pembelajaran <b>'.e($data->title).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Course::uuid($request->id);
                $order = $data->order;
                $list['category'] = Reference::whereNull('deleted_at')->where('type', 'Kategori Pembelajaran')->orderBy('order')->orderBy('created_at')->pluck('label', 'id')->toArray();
                $title = 'Ubah';
                return view('modules.master.course.create', compact('data', 'action', 'title', 'list', 'order'));
                break;

            case 'update':
                $data = Course::uuid($request->id);
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                    'category_id' => 'required',
                    'lesson_hours' => 'nullable|numeric',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    if ($request->has('image')) {
                        $request->validate([
                            'image' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:300',
                        ], [
                            'required' => 'Wajib diisi!',
                            'image.mimes' => 'Format file wajib jpg/jpeg/png!',
                            'image.max' => 'Ukuran file maksimal 300 KB!',
                        ]);

                        if ($request->hasFile('image')) {
                            
                            // check byte
                            $byte = magicBytes($request->file('image')->getRealPath());

                            if(empty($byte)){
                                return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                                break;
                            }

                            if ($data->image) {
                                $filepath = $data->image;
                                $file_exist = Storage::exists($filepath);
                                if ($file_exist) {
                                    Storage::delete($filepath);
                                }  
                            }

                            $uploaded = $request->file('image');
                            $extension = $uploaded->getClientOriginalExtension();

                            $filename = Str::uuid()->toString().'.'.$extension;
                            $destinationPath = 'course/image/'.$filename;

                            Storage::put($destinationPath, file_get_contents($request->file('image')->getRealPath()));

                            $data->image = $destinationPath;
                        }
                    }

                    $data->category_id = $request->category_id;
                    $data->order = $request->order;
                    $data->title = getTextSanitation($request->title);
                    $data->description = getTextSanitation($request->description);
                    $data->type = $request->type;
                    $data->lesson_hours = ($request->type=='One') ? $request->lesson_hours : null;
                    $data->updated_by = session('id');
                    $data->save();

                    Course::where('course_id', $data->id)->update(['category_id' => $data->category_id]);
                    DB::commit();
                    return redirect('master/course/index')->with('success', 'Pembelajaran <b>'.e($data->title).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Course::with(['course', 'category', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.'.$action, compact('data'));
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Course::uuid($id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'certificate':
                $data = Course::with(['category', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.'.$action, compact('data'));
                break;

            case 'certificate_update':
                $data = Course::uuid($request->id);
                if ($data->certificate_bg) {
                    $request->validate([
                        'certificate_bg' => 'mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:5120',
                        'certificate_sign' => 'mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:512',
                        'certificate_signer_position' => 'required',
                        'certificate_signer_name' => 'required',
                    ], [
                        'required' => 'Wajib diisi!',
                        'mimes' => 'Format file wajib jpg/jpeg/png!',
                        'certificate_bg.max' => 'Ukuran file maksimal 5120 KB!',
                        'certificate_sign.max' => 'Ukuran file maksimal 512 KB!',
                    ]);
                } else {
                    $request->validate([
                        'certificate_bg' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:5120',
                        'certificate_sign' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:512',
                        'certificate_signer_position' => 'required',
                        'certificate_signer_name' => 'required',
                    ], [
                        'required' => 'Wajib diisi!',
                        'mimes' => 'Format file wajib jpg/jpeg/png!',
                        'certificate_bg.max' => 'Ukuran file maksimal 5120 KB!',
                        'certificate_sign.max' => 'Ukuran file maksimal 512 KB!',
                    ]);
                }

                if ($request->hasFile('certificate_bg')) {
                    if ($data->certificate_bg) {
                        $filepath = $data->certificate_bg;
                        $file_exist = Storage::exists($filepath);
                        if ($file_exist) {
                            Storage::delete($filepath);
                        }  
                    }

                    $uploaded = $request->file('certificate_bg');
                    $extension = $uploaded->getClientOriginalExtension();

                    $exp = explode('-', Str::uuid()->toString());
                    $filename = $data->id.'-background-.'.$exp[0].$extension;
                    $destinationPath = 'course/certificate/'.$filename;

                    Storage::put($destinationPath, file_get_contents($request->file('certificate_bg')->getRealPath()));

                    $data->certificate_bg = $destinationPath;
                }

                if ($request->hasFile('certificate_sign')) {
                    if ($data->certificate_sign) {
                        $filepath = $data->certificate_sign;
                        $file_exist = Storage::exists($filepath);
                        if ($file_exist) {
                            Storage::delete($filepath);
                        }  
                    }

                    $uploaded = $request->file('certificate_sign');
                    $extension = $uploaded->getClientOriginalExtension();

                    $exp = explode('-', Str::uuid()->toString());
                    $filename = $data->id.'-sign-.'.$exp[0].$extension;
                    $destinationPath = 'course/certificate/'.$filename;

                    Storage::put($destinationPath, file_get_contents($request->file('certificate_sign')->getRealPath()));

                    $data->certificate_sign = $destinationPath;
                }

                $data->certificate_signer_position = getTextSanitation($request->certificate_signer_position);
                $data->certificate_signer_name = getTextSanitation($request->certificate_signer_name);
                $data->updated_by = session('id');
                $data->save();
                return redirect('master/course/certificate?id='.$data->id)->with('success', 'Template sertifikat <b>'.e($data->title).'</b> berhasil diperbarui.');
                break;

            case 'certificate_preview':
                $course = Course::uuid($request->id);
                $title = $course->title;
                $number = '000/PINTERSMKPO/DITWASDAR PO BPOM/'.date('Y', strtotime($course->created_at));
                $name = 'Nama Peserta';
                $signer_position = $course->certificate_signer_position;
                $signer_name = $course->certificate_signer_name;

                $path = 'img/logo.png';
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $logo = 'data:image/'.$type.';base64,'.base64_encode($data);

                $bg = null;
                if ($course->certificate_bg) {
                    $path = 'storage/'.$course->certificate_bg;
                    $type = pathinfo($path, PATHINFO_EXTENSION);
                    $data = file_get_contents($path);
                    $bg = 'data:image/'.$type.';base64,'.base64_encode($data);
                }

                $sign = null;
                if ($course->certificate_sign) {
                    $path = 'storage/'.$course->certificate_sign;
                    $type = pathinfo($path, PATHINFO_EXTENSION);
                    $data = file_get_contents($path);
                    $sign = 'data:image/'.$type.';base64,'.base64_encode($data);
                }

                $stamp_path = 'img/stamp-bpom.png';
                $stamp_type = pathinfo($stamp_path, PATHINFO_EXTENSION);
                $stamp_data = file_get_contents($stamp_path);
                $stamp = 'data:image/'.$stamp_type.';base64,'.base64_encode($stamp_data);

                $stamp1_top = 268;
                $contents = [];
                if ($course->type == 'One') {
                    $contents[0]['id'] = $course->id;
                    $contents[0]['no'] = 1;
                    $contents[0]['title'] = $course->title;
                    $contents[0]['lesson_hours'] = $course->lesson_hours;
                } else { //  Many
                    $subs = $course->subs;
                    foreach ($subs as $key => $sub) {
                        $contents[$key]['id'] = $sub->id;
                        $contents[$key]['no'] = $key+1;
                        $contents[$key]['title'] = $sub->title;
                        $contents[$key]['lesson_hours'] = $sub->lesson_hours;
                        if ($key > 0) {
                            $stamp1_top += 25;
                        }
                    }
                }

                $pdf = Pdf::loadView('modules.mycourse.certificate', compact('title', 'number', 'name', 'logo', 'bg', 'sign', 'stamp', 'signer_position', 'signer_name', 'contents', 'stamp1_top'))->setPaper('a4', 'landscape')->setOptions(['dpi' => 300, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true]);
                return $pdf->stream('Sertifikat '.$title.'.pdf');
                break;

            case 'publish':
                $uuid = getDecryptId($request->id);
                $course = Course::uuid($uuid);
                if ($course->type == 'One') {
                    $exist = Content::where('course_id', $course->id)->whereNull('deleted_at')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) materi!']);
                    $exist = Question::where('course_id', $course->id)->whereNull('deleted_at')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) bank soal!']);
                    $exist = Quiz::where('course_id', $course->id)->whereNull('deleted_at')->where('category', 'Pre Test')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan settingan kategori Pre Test pada menu Kuis!']);
                    $exist = Quiz::where('course_id', $course->id)->whereNull('deleted_at')->where('category', 'Post Test')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan settingan kategori Post Test pada menu Kuis!']);
                    $exist = Survey::where('course_id', $course->id)->whereNull('deleted_at')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) survey!']);
                    if (!$course->certificate_bg) return response()->json(['status' => 'FAILED', 'message' => 'Wajib melakukan settingan sertifikat pelatihan!']);
                } else {
                    $exist = Course::where('course_id', $course->id)->whereNull('deleted_at')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) sub pembelajaran!']);
                    $subs = $course->subs;
                    foreach ($subs as $key => $sub) {
                        $exist = Content::where('course_id', $sub->id)->whereNull('deleted_at')->exists();
                        if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Sub pembelajaran <b>'.$sub->title.'</b> wajib ditambahkan minimal 1 (satu) materi!']);
                        if ($sub->has_quiz) {
                            $exist = Question::where('course_id', $sub->id)->whereNull('deleted_at')->exists();
                            if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Sub pembelajaran <b>'.$sub->title.'</b> wajib ditambahkan minimal 1 (satu) bank soal untuk Kuis!']);
                            $exist = Quiz::where('course_id', $sub->id)->whereNull('deleted_at')->where('category', 'Quiz')->exists();
                            if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Sub pembelajaran <b>'.$sub->title.'</b> wajib ditambahkan settingan kategori Quiz pada menu Kuis!']);
                        }
                    }
                    $exist = Quiz::where('course_id', $course->id)->whereNull('deleted_at')->where('category', 'Pre Test')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan settingan kategori Pre Test pada menu Kuis!']);
                    $exist = Quiz::where('course_id', $course->id)->whereNull('deleted_at')->where('category', 'Post Test')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan settingan kategori Post Test pada menu Kuis!']);
                    $exist = Survey::where('course_id', $course->id)->whereNull('deleted_at')->exists();
                    if (!$exist) return response()->json(['status' => 'FAILED', 'message' => 'Wajib menambahkan minimal 1 (satu) survey!']);
                    if (!$course->certificate_bg) return response()->json(['status' => 'FAILED', 'message' => 'Wajib melakukan settingan sertifikat pelatihan!']);
                }
                foreach ($course->type == 'One' ? [$course] : array_merge([$course], $course->subs->where('has_quiz', true)->all()) as $pool) {
                    $shortage = $this->questionPoolShortage($pool);
                    if ($shortage) return response()->json(['status' => 'FAILED', 'message' => $shortage]);
                }
                $course->published_at = date('Y-m-d H:i:s');
                $course->save();
                return response()->json(['status' => 'OK', 'message' => 'Successfully']);
                break;

            case 'unpublish':
                $uuid = getDecryptId($request->id);
                $course = Course::uuid($uuid);
                $course->published_at = null;
                $course->save();
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseCategory(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'inactive', 'active', 'delete', 'destroy']);
        switch ($action) {
            case 'index':
                $items = Reference::where('type', 'Kategori Pembelajaran')->where('is_deleted', false)->orderBy('order')->orderBy('created_at')->get();

                $param['label'] = getSearchText($request->label);
                $param['status'] = $request->status ?? 'All';
                $param['limit'] = $request->limit ?? 10;

                $param['status'] = getTextSanitation($param['status']);
                $param['limit'] = getTextSanitation($param['limit']);
                if (filter_var($param['limit'], FILTER_VALIDATE_INT) === false) {
                    $param['limit'] = 10;
                }
                
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['label']) { $q .= " and label ilike ?"; $qb[] = getLikePattern($param['label']); }
                switch ($param['status']) {
                    case 'Aktif': $q .= " and deleted_at is null"; break;
                    case 'Tidak Aktif': $q .= " and deleted_at is not null"; break;
                }

                try {
                    $items = Reference::with(['courses'])->whereRaw("type='Kategori Pembelajaran' and is_deleted = false".$q, $qb)->orderBy('order')->orderBy('created_at')->paginate($param['limit']);
                    return view('modules.master.course.category.'.$action, compact('items', 'param', 'list'));
                } catch (Exception $e) {
                    return redirect('master/course/category/index');
                }
                break;

            case 'create':
                $order = Reference::whereNull('deleted_at')->where('type', 'Kategori Pembelajaran')->max('order');
                $order++;
                $title = 'Tambah';
                return view('modules.master.course.category.'.$action, compact('action', 'title', 'order'));
                break;

            case 'store':
                $request->validate([
                    'label' => 'required|max:500',
                    'order' => 'required|numeric|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $data = Reference::create([
                    'type' => 'Kategori Pembelajaran',
                    'label' => getTextSanitation($request->label),
                    'order' => $request->order,
                    'created_by' => session('id'),
                ]);
                return redirect('master/course/category/index')->with('success', 'Kategori Pembelajaran <b>'.e($data->label).'</b> berhasil disimpan.');
                break;

            case 'edit':
                $data = Reference::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                return view('modules.master.course.category.create', compact('data', 'action', 'title', 'order'));
                break;

            case 'update':
                $data = Reference::uuid($request->id);
                $request->validate([
                    'label' => 'required|max:500',
                    'order' => 'required|numeric|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                $data->label = getTextSanitation($request->label);
                $data->order = $request->order;
                $data->updated_by = session('id');
                $data->save();
                return redirect('master/course/category/index')->with('success', 'Kategori Pembelajaran <b>'.e($data->label).'</b> berhasil diperbarui.');
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $data = Reference::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $data = Reference::uuid($id);
                $data->deleted_at = null;
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Reference::uuid($id);
                if (is_null($data->deleted_at)) {
                    return response()->json(['status' => 'FAILED', 'message' => 'Data harus dalam status Tidak Aktif sebelum dihapus dari list.'], 400);
                }
                $data->is_deleted = true;
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'destroy':
                $id = getDecryptId($request->id);
                $data = Reference::uuid($id);
                $data->delete();
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseSub(Request $request, $course_id, $action=null)
    {
        if (!isAdmin()) abort(403);
        $course = Course::uuid($request->course_id);
        if ($course->type != 'Many') abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'delete']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['description'] = getSearchText($request->description);
                $param['category'] = getSearchText($request->category);
                $param['limit'] = $request->limit ?? 10;
                
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = " and c.course_id=?"; $qb = [$course->id];
                if ($param['title']) { $q .= " and c.title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['description']) { $q .= " and c.description ilike ?"; $qb[] = getLikePattern($param['description']); }
                if ($param['category']) { $q .= " and r.label ilike ?"; $qb[] = getLikePattern($param['category']); }

                try {
                    $items = DB::table('courses as c')->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("c.deleted_at is null".$q, $qb)
                        ->selectRaw("c.*, r.label as category")
                        ->orderBy('c.order', 'desc')
                        ->paginate($param['limit']);
                    return view('modules.master.course.sub.'.$action, compact('course', 'items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('master/course/'.$course->id.'/sub/index');
                }
                break;

            case 'create':
                $order = Course::whereNull('deleted_at')->where('course_id', $course->id)->max('order');
                $order++;
                $title = 'Tambah';
                $has_quiz = null;
                return view('modules.master.course.sub.'.$action, compact('action', 'title', 'order', 'course', 'has_quiz'));
                break;

            case 'store':
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'has_quiz' => 'required',
                    'image' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:300',
                    'lesson_hours' => 'nullable|numeric',
                ], [
                    'required' => 'Wajib diisi!',
                    'image.mimes' => 'Format file wajib jpg/jpeg/png!',
                    'image.max' => 'Ukuran file maksimal 300 KB!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    if ($request->hasFile('image')) {
                        $uploaded = $request->file('image');
                        $extension = $uploaded->getClientOriginalExtension();

                        $filename = Str::uuid()->toString().'.'.$extension;
                        $destinationPath = 'course/image/'.$filename;

                        Storage::put($destinationPath, file_get_contents($request->file('image')->getRealPath()));
                    } else {
                        return back()->with('failed', 'Tidak ada image yang diunggah!')->withInput();
                    }

                    $data = Course::create([
                        'course_id' => $course->id,
                        'category_id' => $course->category_id,
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        'order' => $request->order,
                        'has_quiz' => ($request->has_quiz == 'Ya') ? true : false,
                        'image' => $destinationPath,
                        'type' => 'One',
                        'lesson_hours' => $request->lesson_hours,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/sub/index')->with('success', 'Sub Pembelajaran <b>'.e($data->title).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Course::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                $has_quiz = $data->has_quiz ? 'Ya' : 'Tidak';
                return view('modules.master.course.sub.create', compact('data', 'action', 'title', 'order', 'course', 'has_quiz'));
                break;

            case 'update':
                $data = Course::uuid($request->id);
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'has_quiz' => 'required',
                    'lesson_hours' => 'nullable|numeric',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    if ($request->has('image')) {
                        $request->validate([
                            'image' => 'required|mimes:jpg,JPG,jpeg,JPEG,png,PNG|max:300',
                        ], [
                            'required' => 'Wajib diisi!',
                            'image.mimes' => 'Format file wajib jpg/jpeg/png!',
                            'image.max' => 'Ukuran file maksimal 300 KB!',
                        ]);

                        if ($request->hasFile('image')) {
                            if ($data->image) {
                                $filepath = $data->image;
                                $file_exist = Storage::exists($filepath);
                                if ($file_exist) {
                                    Storage::delete($filepath);
                                }  
                            }

                            $uploaded = $request->file('image');
                            $extension = $uploaded->getClientOriginalExtension();

                            $filename = Str::uuid()->toString().'.'.$extension;
                            $destinationPath = 'course/image/'.$filename;

                            Storage::put($destinationPath, file_get_contents($request->file('image')->getRealPath()));

                            $data->image = $destinationPath;
                        }
                    }

                    $has_quiz = ($request->has_quiz == 'Ya') ? true : false;

                    $data->category_id = $course->category_id;
                    $data->order = $request->order;
                    $data->title = getTextSanitation($request->title);
                    $data->description = getTextSanitation($request->description);
                    $data->has_quiz = $has_quiz;
                    $data->lesson_hours = $request->lesson_hours;
                    $data->updated_by = session('id');
                    $data->save();

                    CourseUser::where('course_id', $data->id)->update(['course_order' => $request->order, 'lesson_hours' => $request->lesson_hours]);
                    CourseUser::where('course_id', $data->id)->whereNull('time_quiz')->update(['has_quiz' => $has_quiz]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/sub/index')->with('success', 'Sub Pembelajaran <b>'.e($data->title).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Course::with(['course', 'category', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.sub.'.$action, compact('data', 'course'));
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Course::uuid($id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseContent(Request $request, $course_id, $action=null)
    {
        if (!isAdmin()) abort(403);
        $course = Course::uuid($request->course_id);
        $this->requirePost($request, $action, ['store', 'update', 'delete']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['description'] = getSearchText($request->description);
                $param['type'] = getSearchText($request->type);
                $param['limit'] = $request->limit ?? 10;
                
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = " and course_id=?"; $qb = [$course->id];
                if ($param['title']) { $q .= " and title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['description']) { $q .= " and description ilike ?"; $qb[] = getLikePattern($param['description']); }
                if ($param['type']) { $q .= " and type ilike ?"; $qb[] = getLikePattern($param['type']); }

                try {
                    $items = Content::with(['courseUserContents'])->whereRaw("deleted_at is null".$q, $qb)->orderBy('order', 'desc')->paginate($param['limit']);
                    return view('modules.master.course.content.'.$action, compact('course', 'items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('master/course/'.$course->id.'/content/index');
                }
                break;

            case 'create':
                $order = Content::whereNull('deleted_at')->where('course_id', $course->id)->max('order');
                $order++;
                $title = 'Tambah';
                $exist = false;
                $duration_iframe = null;
                return view('modules.master.course.content.'.$action, compact('action', 'title', 'order', 'course', 'exist', 'duration_iframe'));
                break;

            case 'store':
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    $file_size = null;
                    $file_type = null;
                    $duration_iframe = null;
                    $link = null;

                    if ($request->type == 'iframe') {
                        $request->validate([
                            'link' => 'required',
                            'duration_iframe' => 'required|numeric',
                        ], [
                            'required' => 'Wajib diisi!',
                        ]);

                        $duration_iframe = ($request->duration_iframe * 60);
                        $link = $request->link;
                    } else {
                        $request->validate([
                            'file' => 'required|max:50000',
                        ], [
                            'file.required' => 'Wajib diisi!',
                            'file.max' => 'Ukuran file maksimal 50 MB!',
                        ]);

                        switch ($request->type) {
                            case 'video':
                                $validator = Validator::make($request->all(), [
                                    'file' => 'required|mimes:mp4,mkv,avi',
                                ], [
                                    'file.mimes' => 'Format file wajib mp4/mkv/avi!',
                                ]);
                                break;

                            case 'pdf':
                                $validator = Validator::make($request->all(), [
                                    'file' => 'mimes:pdf,PDF',
                                ], [
                                    'file.mimes' => 'Format file wajib pdf!',
                                ]);
                                break;

                            case 'ppt':
                                $validator = Validator::make($request->all(), [
                                    'file' => 'mimes:pptx,ppt',
                                ], [
                                    'file.mimes' => 'Format file wajib ppt/pptx!',
                                ]);
                                break;

                            case 'word':
                                $validator = Validator::make($request->all(), [
                                    'file' => 'mimes:docx,doc',
                                ], [
                                    'file.mimes' => 'Format file wajib doc/docx!',
                                ]);
                                break;
                            
                            default: abort(404); break;
                        }

                        if ($validator->fails()) {
                            $input_error = e($validator->errors()->first());
                            return back()->with('failed', $input_error)->withInput();
                        }

                        if ($request->hasFile('file')) {

                            // check byte
                            $byte = magicBytes($request->file('file')->getRealPath());

                            if(empty($byte)){
                                return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                                break;
                            }

                            $uploaded = $request->file('file');
                            $extension = $uploaded->getClientOriginalExtension();

                            $exp = explode('-', Str::uuid()->toString());
                            $filename = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
                            $filename = $exp[0].'-'.Str::slug($filename).'.'.$extension;
                            $destinationPath = 'course/content/'.$filename;
                            $file_size = $uploaded->getSize();
                            $file_type = $uploaded->extension();

                            Storage::put($destinationPath, file_get_contents($request->file('file')->getRealPath()));
                        } else {
                            return back()->with('failed', 'Tidak ada file yang diunggah!')->withInput();
                        }
                    }

                    $data = Content::create([
                        'course_id' => $course->id,
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        'order' => $request->order,
                        'type' => $request->type,
                        'file' => $destinationPath,
                        'file_size' => $file_size,
                        'file_type' => $file_type,
                        'duration_iframe' => $duration_iframe,
                        'link' => $link,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/content/index')->with('success', 'Materi <b>'.e($data->title).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Content::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                $exist = CourseUserContent::where('content_id', $data->id)->exists();
                $duration_iframe = round($data->duration_iframe / 60);
                return view('modules.master.course.content.create', compact('data', 'action', 'title', 'order', 'course', 'exist', 'duration_iframe'));
                break;

            case 'update':
                $data = Content::uuid($request->id);
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    $file_size = null;
                    $file_type = null;
                    $duration_iframe = null;
                    $link = null;

                    if ($request->type == 'iframe') {
                        $request->validate([
                            'link' => 'required',
                            'duration_iframe' => 'required|numeric',
                        ], [
                            'required' => 'Wajib diisi!',
                        ]);

                        if ($data->file) {
                            $filepath = $data->file;
                            $file_exist = Storage::exists($filepath);
                            if ($file_exist) {
                                Storage::delete($filepath);
                            }  
                        }

                        $duration_iframe = ($request->duration_iframe * 60);
                        $link = $request->link;
                    } else {
                        $destinationPath = $data->file;
                        $file_size = $data->file_size;
                        $file_type = $data->file_type;

                        if ($request->hasFile('file')) {
                            $request->validate([
                                'file' => 'max:50000',
                            ], [
                                'file.max' => 'Ukuran file maksimal 50 MB!',
                            ]);

                            switch ($request->type) {
                                case 'video':
                                    $validator = Validator::make($request->all(), [
                                        'file' => 'required|mimes:mp4,mkv,avi',
                                    ], [
                                        'file.mimes' => 'Format file wajib mp4/mkv/avi!',
                                    ]);
                                    break;

                                case 'pdf':
                                    $validator = Validator::make($request->all(), [
                                        'file' => 'mimes:pdf,PDF',
                                    ], [
                                        'file.mimes' => 'Format file wajib pdf!',
                                    ]);
                                    break;

                                case 'ppt':
                                    $validator = Validator::make($request->all(), [
                                        'file' => 'mimes:pptx,ppt',
                                    ], [
                                        'file.mimes' => 'Format file wajib ppt/pptx!',
                                    ]);
                                    break;

                                case 'word':
                                    $validator = Validator::make($request->all(), [
                                        'file' => 'mimes:docx,doc',
                                    ], [
                                        'file.mimes' => 'Format file wajib doc/docx!',
                                    ]);
                                    break;
                                
                                default: abort(404); break;
                            }

                            if ($validator->fails()) {
                                $input_error = e($validator->errors()->first());
                                return back()->with('failed', $input_error)->withInput();
                            }

                            // check byte
                            $byte = magicBytes($request->file('file')->getRealPath());

                            if(empty($byte)){
                                return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                                break;
                            }

                            if ($data->file) {
                                $filepath = $data->file;
                                $file_exist = Storage::exists($filepath);
                                if ($file_exist) {
                                    Storage::delete($filepath);
                                }  
                            }

                            $uploaded = $request->file('file');
                            $extension = $uploaded->getClientOriginalExtension();

                            $exp = explode('-', Str::uuid()->toString());
                            $filename = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
                            $filename = $exp[0].'-'.Str::slug($filename).'.'.$extension;
                            $destinationPath = 'course/content/'.$filename;
                            $file_size = $uploaded->getSize();
                            $file_type = $uploaded->extension();

                            Storage::put($destinationPath, file_get_contents($request->file('file')->getRealPath()));
                        }
                    }

                    $data->title = getTextSanitation($request->title);
                    $data->description = getTextSanitation($request->description);
                    $data->order = $request->order;
                    $data->type = $request->type;
                    $data->file = $destinationPath;
                    $data->file_size = $file_size;
                    $data->file_type = $file_type;
                    $data->duration_iframe = $duration_iframe;
                    $data->link = $link;
                    $data->updated_by = session('id');
                    $data->save();

                    // Update Transaksi Pembelajaran
                    CourseUserContent::where('content_id', $data->id)->update([
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        // 'order' => $request->order,
                        'type' => $request->type,
                        'file' => $destinationPath,
                        'file_size' => $file_size,
                        'file_type' => $file_type,
                        'duration_iframe' => $duration_iframe,
                        'link' => $link,
                        'updated_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/content/index')->with('success', 'Materi <b>'.e($data->title).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Content::with(['course', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.content.'.$action, compact('data', 'course'));
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Content::uuid($id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();

                // Delete Transaksi Pembelajaran
                CourseUserContent::where('content_id', $data->id)->update(['updated_by' => session('id'), 'deleted_at' => date('Y-m-d H:i:s')]);
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseQuestion(Request $request, $course_id, $action=null)
    {
        if (!isAdmin()) abort(403);
        $course = Course::uuid($request->course_id);
        $this->requirePost($request, $action, ['store', 'update', 'delete', 'upload']);
        // Questions are added through the Excel upload only (no form in the UI), which
        // checks for duplicate questions; the form actions are not available.
        if (in_array($action, ['create', 'store', 'edit', 'update'], true)) {
            abort(404);
        }
        switch ($action) {
            case 'index':
                $param['type'] = getSearchText($request->type);
                $param['label'] = getSearchText($request->label);
                $param['answers'] = getSearchText($request->answers);
                $param['limit'] = $request->limit ?? 10;
                
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = " and course_id=?"; $qb = [$course->id];
                if ($param['type']) { $q .= " and type ilike ?"; $qb[] = getLikePattern($param['type']); }
                if ($param['label']) { $q .= " and label ilike ?"; $qb[] = getLikePattern($param['label']); }
                if ($param['answers']) { $q .= " and answers::text ilike ?"; $qb[] = getLikePattern($param['answers']); }

                try {
                    $items = Question::whereRaw("deleted_at is null".$q, $qb)->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.master.course.question.'.$action, compact('course', 'items', 'param', 'list'));
                } catch (Exception $e) {
                    return redirect('master/course/'.$course->id.'/question/index');
                }
                break;

            case 'create':
                $title = 'Tambah';
                return view('modules.master.course.question.'.$action, compact('action', 'title', 'content'));
                break;

            case 'store':
                $request->validate([
                    'type' => 'required',
                    'label' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    $file_size = null;
                    $file_type = null;
                    $duration_iframe = null;
                    $link = null;

                    if ($request->type == 'iframe') {
                        $request->validate([
                            'link' => 'required',
                            'duration_iframe' => 'required|numeric',
                        ], [
                            'required' => 'Wajib diisi!',
                        ]);

                        $duration_iframe = $request->duration_iframe;
                        $link = $request->link;
                    } else {
                        $request->validate([
                            'file' => 'required|mimes:mp4,mkv,avi,pdf,PDF,pptx,ppt,docx,doc|max:20000',
                        ], [
                            'required' => 'Wajib diisi!',
                            'file.mimes' => 'Format file wajib video/pdf/ppt/pptx/doc/docx!',
                            'file.max' => 'Ukuran file maksimal 20 MB!',
                        ]);

                        if ($request->hasFile('file')) {
                            // check byte
                            $byte = magicBytes($request->file('file')->getRealPath());

                            if(empty($byte)){
                                return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                                break;
                            }
                            
                            $uploaded = $request->file('file');
                            $extension = $uploaded->getClientOriginalExtension();

                            $filename = Str::uuid()->toString().'.'.$extension;
                            $destinationPath = 'course/question/'.$filename;
                            $file_size = $uploaded->getSize();
                            $file_type = $uploaded->extension();

                            Storage::put($destinationPath, file_get_contents($request->file('file')->getRealPath()));
                        } else {
                            return back()->with('failed', 'Tidak ada file yang diunggah!')->withInput();
                        }
                    }

                    $data = Question::create([
                        'course_id' => $course->id,
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        'order' => $request->order,
                        'type' => $request->type,
                        'file' => $destinationPath,
                        'file_size' => $file_size,
                        'file_type' => $file_type,
                        'duration_iframe' => $duration_iframe,
                        'link' => $link,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/question/index')->with('success', 'Materi <b>'.e($data->title).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Question::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                return view('modules.master.course.question.create', compact('data', 'action', 'title', 'order', 'course'));
                break;

            case 'update':
                $data = Question::uuid($request->id);
                $request->validate([
                    'order' => 'required|numeric|min:1',
                    'title' => 'required|max:500',
                    'description' => 'required',
                    'type' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $destinationPath = null;
                    $file_size = null;
                    $file_type = null;
                    $duration_iframe = null;
                    $link = null;

                    if ($request->type == 'iframe') {
                        $request->validate([
                            'link' => 'required',
                            'duration_iframe' => 'required|numeric',
                        ], [
                            'required' => 'Wajib diisi!',
                        ]);

                        if ($data->file) {
                            $filepath = $data->file;
                            $file_exist = Storage::exists($filepath);
                            if ($file_exist) {
                                Storage::delete($filepath);
                            }  
                        }

                        $duration_iframe = $request->duration_iframe;
                        $link = $request->link;
                    } else {
                        $destinationPath = $data->file;
                        $file_size = $data->file_size;
                        $file_type = $data->file_type;

                        if ($request->hasFile('file')) {
                            $request->validate([
                                'file' => 'mimes:mp4,mkv,avi,pdf,PDF,pptx,ppt,docx,doc|max:20000',
                            ], [
                                'file.mimes' => 'Format file wajib video/pdf/ppt/pptx/doc/docx!',
                                'file.max' => 'Ukuran file maksimal 20 MB!',
                            ]);

                            // check byte
                            $byte = magicBytes($request->file('file')->getRealPath());

                            if(empty($byte)){
                                return back()->with('warning', 'Mohon menggunakan file yang benar!')->withInput();
                                break;
                            }

                            if ($data->file) {
                                $filepath = $data->file;
                                $file_exist = Storage::exists($filepath);
                                if ($file_exist) {
                                    Storage::delete($filepath);
                                }  
                            }

                            $uploaded = $request->file('file');
                            $extension = $uploaded->getClientOriginalExtension();

                            $filename = Str::uuid()->toString().'.'.$extension;
                            $destinationPath = 'course/question/'.$filename;
                            $file_size = $uploaded->getSize();
                            $file_type = $uploaded->extension();

                            Storage::put($destinationPath, file_get_contents($request->file('file')->getRealPath()));
                        }
                    }

                    $data->title = getTextSanitation($request->title);
                    $data->description = getTextSanitation($request->description);
                    $data->order = $request->order;
                    $data->type = $request->type;
                    $data->file = $destinationPath;
                    $data->file_size = $file_size;
                    $data->file_type = $file_type;
                    $data->duration_iframe = $duration_iframe;
                    $data->link = $link;
                    $data->updated_by = session('id');
                    $data->save();
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/question/index')->with('success', 'Materi <b>'.e($data->title).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Question::with(['course', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.question.'.$action, compact('data', 'course'));
                break;

            case 'delete':
                $id = getDecryptId($request->id);
                $data = Question::uuid($id);
                $data->updated_by = session('id');
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'form_upload':
                return view('modules.master.course.question.'.$action, compact('action', 'course'));
                break;

            case 'upload':
                ini_set('memory_limit', '-1');
                ini_set('max_execution_time', 7200); // 120 menit

                $request->validate([
                    'excel' => 'required|mimes:xlsx',
                ], [
                    'excel.required' => 'File excel harus dipilih!',
                ]);

                $file = $request->file('excel');
                $filename = session('id').'-'.date('YmdHis').'-'. $file->getClientOriginalName();
                $destinationPath = 'import/'.$filename;
                Storage::put($destinationPath, file_get_contents($file->getRealPath()));

                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::path($destinationPath));
                $sheet = $spreadsheet->getSheet(0);
                $heighest_row = $sheet->getHighestDataRow();

                Storage::delete($destinationPath);
                try {
                    $data = [];
                    $i = 0;
                    for ($r = 3; $r <= $heighest_row; $r++) {
                        $input = [];
                        $input['label'] = trim($sheet->getCellByColumnAndRow(2, $r)->getFormattedValue());
                        $input['option1'] = trim($sheet->getCellByColumnAndRow(3, $r)->getFormattedValue());
                        $input['option2'] = trim($sheet->getCellByColumnAndRow(4, $r)->getFormattedValue());
                        $input['option3'] = trim($sheet->getCellByColumnAndRow(5, $r)->getFormattedValue());
                        $input['option4'] = trim($sheet->getCellByColumnAndRow(6, $r)->getFormattedValue());
                        $input['correct_answer'] = trim($sheet->getCellByColumnAndRow(7, $r)->getFormattedValue());
                        $input['type'] = trim($sheet->getCellByColumnAndRow(8, $r)->getFormattedValue());

                        if ($input['label']) {
                            $validator = Validator::make($input, [
                                'label' => 'required',
                                'option1' => 'required',
                                'option2' => 'required',
                                'option3' => 'required',
                                'option4' => 'required',
                                'correct_answer' => 'required|numeric|between:1,4',
                                'type' => 'required|in:Biasa,Menengah,Sulit',
                            ], [
                                'label.required' => 'Isian Jumlah Sampling wajib diisi !!',
                                'option1.required' => 'Isian Pilihan 1 wajib diisi !!',
                                'option2.required' => 'Isian Pilihan 2 wajib diisi !!',
                                'option3.required' => 'Isian Pilihan 3 wajib diisi !!',
                                'option4.required' => 'Isian Pilihan 4 wajib diisi !!',
                                'correct_answer.required' => 'Isian Pilihan Jawaban wajib diisi !!',
                                'correct_answer.numeric' => 'Isian Pilihan Jawaban harus berupa angka !!',
                                'correct_answer.between' => 'Isian Pilihan Jawaban harus diisi dengan angka 1-4 !!',
                                'type.required' => 'Isian Tipe Soal wajib diisi !!',
                                'type.in' => 'Isian Tipe Soal harus diisi Biasa/Menengah/Sulit saja !!',
                            ]);

                            if ($validator->fails()) {
                                $input_error = e($validator->errors()->first());
                                return back()->with('failed', $input_error);
                            }

                            $data[$i]['label'] = $input['label'];
                            $data[$i]['row'] = $r;
                            $answers = [
                                ['order' => 1, 'label' => $input['option1']],
                                ['order' => 2, 'label' => $input['option2']],
                                ['order' => 3, 'label' => $input['option3']],
                                ['order' => 4, 'label' => $input['option4']],
                            ];
                            $data[$i]['answers'] = json_encode($answers);
                            $data[$i]['correct_answer'] = $input['correct_answer'];
                            $data[$i]['type'] = $input['type'];
                            $i++;
                        }
                    }

                    // The same question (text and options) twice would let a participant get it twice.
                    $existing = Question::where('course_id', $course->id)->whereNull('deleted_at')->get(['label', 'answers'])
                        ->map(fn ($question) => Question::questionKey($question->label, $question->answers))->flip();
                    $seen = [];
                    $duplicates = [];
                    foreach ($data as $item) {
                        $key = Question::questionKey($item['label'], $item['answers']);
                        if (isset($seen[$key])) {
                            $duplicates[] = 'baris '.$item['row'].' sama dengan baris '.$seen[$key];
                        } elseif (isset($existing[$key])) {
                            $duplicates[] = 'baris '.$item['row'].' sudah ada di bank soal';
                        }
                        $seen[$key] = $seen[$key] ?? $item['row'];
                    }
                    if (count($duplicates) > 0) {
                        $shown = array_slice($duplicates, 0, 10);
                        $more = count($duplicates) - count($shown);
                        return back()->with('failed', 'Upload dibatalkan, ditemukan soal yang sama: '.implode('; ', $shown).($more > 0 ? '; dan '.$more.' lainnya' : '').'. Perbaiki file lalu upload ulang.');
                    }

                    if (count($data) > 0) {
                        foreach ($data as $key => $item) {
                            Question::create([
                                'course_id' => $course->id,
                                'label' => $item['label'],
                                'answers' => $item['answers'],
                                'correct_answer' => $item['correct_answer'],
                                'type' => $item['type'],
                                'created_by' => session('id'),
                            ]);
                        }

                        return redirect('master/course/'.$course->id.'/question/index')->with('success', 'Berhasil upload format soal');
                    } else {
                        return back()->with('failed', 'Tidak ada data yang diperbarui.');
                    }
                } catch (\Exception $e) {
                    // Detail exception (bisa berisi query/isi file) hanya masuk log server.
                    report($e);
                    return back()->with('failed', 'Upload soal gagal. Periksa kembali format dan isi file.');
                }
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseQuiz(Request $request, $course_id, $action=null)
    {
        if (!isAdmin()) abort(403);
        $course = Course::uuid($request->course_id);
        $this->requirePost($request, $action, ['store', 'update', 'inactive', 'active']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['category'] = getSearchText($request->category);
                $param['status'] = $request->status ?? 'All';
                $param['limit'] = $request->limit ?? 10;
                
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['title']) { $q .= " and title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['category']) { $q .= " and category ilike ?"; $qb[] = getLikePattern($param['category']); }
                switch ($param['status']) {
                    case 'Aktif': $q .= " and deleted_at is null"; break;
                    case 'Tidak Aktif': $q .= " and deleted_at is not null"; break;
                }

                try {
                    $items = Quiz::whereRaw("course_id=?".$q, array_merge([$course->id], $qb))->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.master.course.quiz.'.$action, compact('course', 'items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('master/course/'.$course->id.'/quiz/index');
                }
                break;

            case 'create':
                $title = 'Tambah';
                if ($course->course_id) {
                    $list['category'] = ['Quiz' => 'Quiz'];
                } else {
                    $list['category'] = ['Pre Test' => 'Pre Test', 'Post Test' => 'Post Test'];
                }
                $duration = null;
                return view('modules.master.course.quiz.'.$action, compact('action', 'title', 'course', 'list', 'duration'));
                break;

            case 'store':
                $request->validate([
                    'title' => 'required|max:500',
                    'category' => ['required', \Illuminate\Validation\Rule::in($course->course_id ? ['Quiz'] : ['Pre Test', 'Post Test'])],
                    'duration' => 'required|numeric',
                    'score_min' => 'required|numeric',
                    'total_soal' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                    'category.in' => 'Kategori tidak valid.',
                    'total_soal.integer' => 'Jumlah soal harus bilangan bulat!',
                    'total_soal.min' => 'Jumlah soal minimal 1!',
                ]);

                $exist = Quiz::where('course_id', $course->id)->where('category', $request->category)->exists();
                if ($exist) {
                    return back()->with('failed', 'Kategori '.e($request->category).' sudah ditambahkan sebelumnya!')->withInput();
                }

                DB::beginTransaction();
                try {
                    $data = Quiz::create([
                        'course_id' => $course->id,
                        'title' => getTextSanitation($request->title),
                        'category' => $request->category,
                        'duration' => ($request->duration * 60),
                        'score_min' => $request->score_min,
                        'total_soal' => $request->total_soal,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    $redirect = redirect('master/course/'.$course->id.'/quiz/index')->with('success', 'Kuis <b>'.e($data->title).'</b> berhasil disimpan.');
                    $warning = $this->questionPoolShortage($course);
                    return $warning ? $redirect->with('warning', $warning.' Pelatihan belum dapat di-publish sebelum bank soal mencukupi.') : $redirect;
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Quiz::uuid($request->id);
                $title = 'Ubah';
                if ($course->course_id) {
                    $list['category'] = ['Quiz' => 'Quiz'];
                } else {
                    $list['category'] = ['Pre Test' => 'Pre Test', 'Post Test' => 'Post Test'];
                }
                $duration = round($data->duration / 60);
                return view('modules.master.course.quiz.create', compact('data', 'action', 'title', 'course', 'list', 'duration'));
                break;

            case 'update':
                $data = Quiz::uuid($request->id);
                $request->validate([
                    'title' => 'required|max:500',
                    'category' => ['required', \Illuminate\Validation\Rule::in($course->course_id ? ['Quiz'] : ['Pre Test', 'Post Test'])],
                    'duration' => 'required|numeric',
                    'score_min' => 'required|numeric',
                    'total_soal' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                    'category.in' => 'Kategori tidak valid.',
                    'total_soal.integer' => 'Jumlah soal harus bilangan bulat!',
                    'total_soal.min' => 'Jumlah soal minimal 1!',
                ]);

                $exist = Quiz::where('course_id', $course->id)->where('category', $request->category)->where('id', '!=', $data->id)->exists();
                if ($exist) {
                    return back()->with('failed', 'Kategori '.e($request->category).' sudah ditambahkan sebelumnya!')->withInput();
                }
                
                DB::beginTransaction();
                try {
                    $data->title = getTextSanitation($request->title);
                    $data->category = $request->category;
                    $data->duration = ($request->duration * 60);
                    $data->score_min = $request->score_min;
                    $data->total_soal = $request->total_soal;
                    $data->updated_by = session('id');
                    $data->save();
                    DB::commit();
                    $redirect = redirect('master/course/'.$course->id.'/quiz/index')->with('success', 'Kuis <b>'.e($data->title).'</b> berhasil diperbarui.');
                    $warning = $this->questionPoolShortage($course);
                    return $warning ? $redirect->with('warning', $warning.' Pelatihan belum dapat di-publish sebelum bank soal mencukupi.') : $redirect;
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Quiz::with(['course', 'userCreated', 'userUpdated'])->uuid($request->id);
                return view('modules.master.course.quiz.'.$action, compact('data', 'course'));
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $data = Quiz::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $data = Quiz::uuid($id);
                $data->deleted_at = null;
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    public function courseSurvey(Request $request, $course_id, $action=null)
    {
        if (!isAdmin()) abort(403);
        $course = Course::uuid($request->course_id);
        $this->requirePost($request, $action, ['store', 'update', 'inactive', 'active']);
        switch ($action) {
            case 'index':
                $param['label'] = getSearchText($request->label);
                $param['status'] = $request->status ?? 'All';
                $param['limit'] = $request->limit ?? 10;
                
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['label']) { $q .= " and label ilike ?"; $qb[] = getLikePattern($param['label']); }
                switch ($param['status']) {
                    case 'Aktif': $q .= " and deleted_at is null"; break;
                    case 'Tidak Aktif': $q .= " and deleted_at is not null"; break;
                }

                try {
                    $items = Survey::whereRaw("course_id=?".$q, array_merge([$course->id], $qb))->orderBy('order')->orderBy('created_at')->paginate($param['limit']);
                    return view('modules.master.course.survey.'.$action, compact('course', 'items', 'param', 'list'));
                } catch (Exception $e) {
                    return redirect('master/course/'.$course->id.'/survey/index');
                }
                break;

            case 'create':
                $order = Survey::whereNull('deleted_at')->where('course_id', $course->id)->max('order');
                $order++;
                $title = 'Tambah';
                return view('modules.master.course.survey.'.$action, compact('action', 'course', 'title', 'order'));
                break;

            case 'store':
                $request->validate([
                    'label' => 'required',
                    'order' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data = Survey::create([
                        'course_id' => $course->id,
                        'label' => getTextSanitation($request->label),
                        'order' => $request->order,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/survey/index')->with('success', 'Survey <b>'.e($data->label).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Survey::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                return view('modules.master.course.survey.create', compact('data', 'action', 'course', 'title', 'order'));
                break;

            case 'update':
                $data = Survey::uuid($request->id);
                $request->validate([
                    'label' => 'required',
                    'order' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data->label = getTextSanitation($request->label);
                    $data->order = $request->order;
                    $data->updated_by = session('id');
                    $data->save();
                    DB::commit();
                    return redirect('master/course/'.$course->id.'/survey/index')->with('success', 'Survey <b>'.e($data->label).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $data = Survey::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $data = Survey::uuid($id);
                $data->deleted_at = null;
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    public function event(Request $request, $action=null)
    {
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'delete']);
        switch ($action) {
            case 'index':
                $param['title'] = getSearchText($request->title);
                $param['date'] = $this->eventMonthFilter($request->date);
                $param['description'] = getSearchText($request->description);
                $param['category'] = getSearchText($request->category);
                $param['limit'] = $request->limit ?? 10;
                
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['title']) { $q .= " and title ilike ?"; $qb[] = getLikePattern($param['title']); }
                if ($param['date']) {
                    // Kegiatan tampil bila rentang tanggalnya beririsan dengan bulan yang dipilih.
                    $month = \Carbon\Carbon::createFromFormat('!Y-m', $param['date']);
                    $q .= " and start_date<=? and end_date>=?";
                    array_push($qb, $month->copy()->endOfMonth()->format('Y-m-d'), $month->format('Y-m-d'));
                }
                if ($param['description']) { $q .= " and description ilike ?"; $qb[] = getLikePattern($param['description']); }
                if ($param['category']) { $q .= " and category ilike ?"; $qb[] = getLikePattern($param['category']); }

                try {
                    $items = Event::whereRaw("deleted_at is null".$q, $qb)->orderBy('created_at', 'desc')->paginate($param['limit']);
                    return view('modules.master.event.'.$action, compact('items', 'param', 'list'));
                } catch (\Exception $e) {
                    return redirect('master/event/index');
                }
                break;

            case 'create':
                $daterange = null;
                $title = 'Tambah';
                return view('modules.master.event.'.$action, compact('action', 'title', 'daterange'));
                break;

            case 'store':
                $range = $this->validateEvent($request);

                DB::beginTransaction();
                try {
                    $data = Event::create([
                        'title' => getTextSanitation($request->title),
                        'description' => getTextSanitation($request->description),
                        'start_date' => $range[0],
                        'end_date' => $range[1],
                        'category' => getTextSanitation($request->category),
                        'created_by' => session('id'),
                    ]);
                    addToLog('Menambah data Event '.$data->title);
                    DB::commit();
                    return redirect('master/event/index')->with('success', 'Kegiatan <b>'.e($data->title).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Event::whereNull('deleted_at')->uuid($request->id);
                $daterange = $data->start_date.' - '.$data->end_date;
                $title = 'Ubah';
                return view('modules.master.event.create', compact('data', 'action', 'title', 'daterange'));
                break;

            case 'update':
                $data = Event::whereNull('deleted_at')->uuid($request->id);
                $range = $this->validateEvent($request);

                DB::beginTransaction();
                try {
                    $data->title = getTextSanitation($request->title);
                    $data->description = getTextSanitation($request->description);
                    $data->start_date = $range[0];
                    $data->end_date = $range[1];
                    $data->category = getTextSanitation($request->category);
                    $data->updated_by = session('id');
                    $data->save();
                    addToLog('Mengubah data Event '.$data->title);
                    DB::commit();
                    return redirect('master/event/index')->with('success', 'Kegiatan <b>'.e($data->title).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'detail':
                $data = Event::with(['userCreated', 'userUpdated'])->whereNull('deleted_at')->uuid($request->id);
                return view('modules.master.event.'.$action, compact('data'));
                break;

            case 'delete':
                $id = getDecryptIdOrNull($request->id);
                $data = Event::whereNull('deleted_at')->uuid($id);

                // Penghapusan dan Log Aktivitas berhasil bersama atau batal bersama.
                DB::beginTransaction();
                try {
                    $data->updated_by = session('id');
                    $data->deleted_at = date('Y-m-d H:i:s');
                    $data->save();
                    addToLog('Menghapus data Event '.$data->title);
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    report($e);
                    return response()->json(['status' => 'FAILED', 'message' => 'Kegiatan gagal dihapus.'], 500);
                }
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    // Filter bulan daftar kegiatan: hanya "YYYY-MM" dengan bulan 01-12, selain itu diabaikan.
    private function eventMonthFilter($value)
    {
        if (!is_string($value) || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) !== 1) {
            return null;
        }
        return $value;
    }

    // Validasi form kegiatan; mengembalikan [tanggal_mulai, tanggal_selesai] dari field daterange.
    private function validateEvent(Request $request)
    {
        $range = null;
        // Nilai disimpan setelah getTextSanitation (tag HTML dibuang), jadi isian yang
        // hanya berisi markup dianggap kosong.
        $notBlank = function ($attribute, $value, $fail) {
            if (trim((string) getTextSanitation($value)) === '') {
                $fail('Wajib diisi!');
            }
        };
        $request->validate([
            'title' => ['bail', 'required', 'string', 'max:500', $notBlank],
            'description' => ['bail', 'required', 'string', $notBlank],
            'category' => ['bail', 'required', 'string', 'max:50', $notBlank],
            'daterange' => ['bail', 'required', 'string', function ($attribute, $value, $fail) use (&$range) {
                $range = $this->parseEventDateRange($value);
                if ($range === false) {
                    $fail('Format tanggal harus YYYY-MM-DD - YYYY-MM-DD dengan tanggal yang valid.');
                } elseif ($range[1] < $range[0]) {
                    $fail('Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
                }
            }],
        ], [
            'required' => 'Wajib diisi!',
            'string' => 'Format isian tidak valid.',
            'max' => 'Maksimal :max karakter.',
        ]);
        return $range;
    }

    private function parseEventDateRange($value)
    {
        if (!is_string($value) || preg_match('/^\s*(\d{4}-\d{2}-\d{2})\s+-\s+(\d{4}-\d{2}-\d{2})\s*$/', $value, $m) !== 1) {
            return false;
        }
        foreach ([$m[1], $m[2]] as $date) {
            [$y, $mo, $d] = array_map('intval', explode('-', $date));
            if (!checkdate($mo, $d, $y)) {
                return false;
            }
        }
        return [$m[1], $m[2]];
    }

    public function survey(Request $request, $action=null)
    {
        abort(404);
        if (!isAdmin()) abort(403);
        $this->requirePost($request, $action, ['store', 'update', 'inactive', 'active']);
        switch ($action) {
            case 'index':
                $param['label'] = getSearchText($request->label);
                $param['type'] = $request->type ?? 'All';
                $param['status'] = $request->status ?? 'All';
                $param['limit'] = $request->limit ?? 10;
                
                $list['type'] = ['All' => 'Semua', 'Skala' => 'Skala', 'Free Text' => 'Free Text'];
                $list['status'] = ['All' => 'Semua', 'Aktif' => 'Aktif', 'Tidak Aktif' => 'Tidak Aktif'];
                $list['limit'] = [5, 10, 15, 20, 25, 50, 75, 100, 150, 200, 250];
                $param['limit'] = getPageLimit($param['limit'], $list['limit']);

                $q = ""; $qb = [];
                if ($param['label']) { $q .= " and label ilike ?"; $qb[] = getLikePattern($param['label']); }
                if ($param['type'] != 'All') { $q .= " and type=?"; $qb[] = $param['type']; }
                switch ($param['status']) {
                    case 'Aktif': $q .= " and deleted_at is null"; break;
                    case 'Tidak Aktif': $q .= " and deleted_at is not null"; break;
                }

                try {
                    $items = Survey::whereRaw("id is not null".$q, $qb)->orderBy('order')->orderBy('created_at')->paginate($param['limit']);
                    return view('modules.master.survey.'.$action, compact('items', 'param', 'list'));
                } catch (Exception $e) {
                    return redirect('master/survey/index');
                }
                break;

            case 'create':
                $order = Survey::whereNull('deleted_at')->max('order');
                $order++;
                $title = 'Tambah';
                return view('modules.master.survey.'.$action, compact('action', 'title', 'order'));
                break;

            case 'store':
                $request->validate([
                    'label' => 'required',
                    'type' => 'required',
                    'order' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data = Survey::create([
                        'label' => getTextSanitation($request->label),
                        'type' => $request->type,
                        'order' => $request->order,
                        'created_by' => session('id'),
                    ]);
                    DB::commit();
                    return redirect('master/survey/index')->with('success', 'Survey <b>'.e($data->label).'</b> berhasil disimpan.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'edit':
                $data = Survey::uuid($request->id);
                $order = $data->order;
                $title = 'Ubah';
                return view('modules.master.survey.create', compact('data', 'action', 'title', 'order'));
                break;

            case 'update':
                $data = Survey::uuid($request->id);
                $request->validate([
                    'label' => 'required',
                    'type' => 'required',
                    'order' => 'required|integer|min:1',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $data->label = getTextSanitation($request->label);
                    $data->type = $request->type;
                    $data->order = $request->order;
                    $data->updated_by = session('id');
                    $data->save();
                    DB::commit();
                    return redirect('master/survey/index')->with('success', 'Survey <b>'.e($data->label).'</b> berhasil diperbarui.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'inactive':
                $id = getDecryptId($request->id);
                $data = Survey::uuid($id);
                $data->deleted_at = date('Y-m-d H:i:s');
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            case 'active':
                $id = getDecryptId($request->id);
                $data = Survey::uuid($id);
                $data->deleted_at = null;
                $data->updated_by = session('id');
                $data->save();
                return response()->json(['status' => 'OK']);
                break;

            default:
                abort(404);
                break;
        }
    }

    /**
     * Bank soal harus cukup agar satu peserta tidak menerima soal yang sama dua
     * kali dalam satu putaran belajar: Pre Test + Post Test + Post Test ulang
     * (soal Pre Test + 2 x soal Post Test), dan 2 x soal Kuis untuk submateri
     * (cadangan untuk pelatihan ulang). Soal kembar (teks dan opsi sama) dihitung satu.
     * Dipakai sebagai syarat Publish dan sebagai peringatan saat menyimpan kuis.
     */
    private function questionPoolShortage(Course $course)
    {
        $quizzes = Quiz::where('course_id', $course->id)->whereNull('deleted_at')->get(['category', 'total_soal']);
        if ($quizzes->isEmpty()) {
            return null;
        }

        $pre = (int) $quizzes->where('category', 'Pre Test')->sum('total_soal');
        $post = (int) $quizzes->where('category', 'Post Test')->sum('total_soal');
        $quiz = (int) $quizzes->where('category', 'Quiz')->sum('total_soal');
        $required = $pre + (2 * $post) + (2 * $quiz);

        $unique = Question::uniqueCount($course->id);
        if ($unique >= $required) {
            return null;
        }

        $parts = [];
        if ($pre) $parts[] = 'Pre Test '.$pre;
        if ($post) $parts[] = '2 &times; Post Test '.$post;
        if ($quiz) $parts[] = '2 &times; Kuis '.$quiz;
        $message = 'Bank soal <b>'.e($course->title).'</b> berisi <b>'.$unique.'</b> soal unik, kurang dari kebutuhan minimal <b>'.$required.'</b> soal ('.implode(' + ', $parts).').';
        $duplicates = Question::where('course_id', $course->id)->whereNull('deleted_at')->count() - $unique;
        if ($duplicates > 0) {
            $message .= ' '.$duplicates.' soal kembar (teks dan opsi jawaban sama) tidak dihitung.';
        }
        return $message.' Tambahkan soal agar peserta tidak menerima soal yang sama.';
    }
}
