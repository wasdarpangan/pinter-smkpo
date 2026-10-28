<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CourseUser;
use App\Models\Content;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\CourseUserQuestion;
use App\Models\Survey;
use App\Models\CourseUserSurvey;
use App\Models\CourseUserContent;
use App\Models\CourseUserHistory;
use App\Models\GeneratorCertificate;
use Barryvdh\DomPDF\Facade\Pdf;
use DB;

class MyCourseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['answer_save', 'remaining_time_update', 'auto_submit', 'survey_submit']);
        switch ($action) {
            case 'index':
                $q = $request->q ?? null;
                $q = getTextSanitation($q);

                $query = ""; $queryBindings = [];
                if (!is_null($q)) {
                    $query .= " and (lower(c.title) ilike ? or lower(c.description) ilike ? or lower(r.label) ilike ?)";
                    $like = '%'.strtolower(str_replace("'",'',$q)).'%';
                    $queryBindings = [$like, $like, $like];
                }

                try {
                    $items = DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and cu.course_user_id is null and cu.user_id=?".$query, array_merge([session('id')], $queryBindings))
                        ->selectRaw("cu.id,c.id as cu_id, c.title, c.description, c.image, cu.created_at, cu.status, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->get();
                    return view('modules.mycourse.'.$action, compact('items', 'q'));
                } catch (\Exception $e) {
                    return redirect('mycourse/index');
                }
                break;

            case 'start':
                $cu = CourseUser::uuid($request->id);
                if (is_null($cu->status)) {
                    $cu->status = 'Belum Aktif';
                    $cu->save();
                }
                switch ($cu->status) {
                    case 'Belum Aktif': return redirect('mycourse/pre?id='.$cu->id); break;
                    case 'Pre Test': return redirect('mycourse/pre?id='.$cu->id); break;
                    case 'Selesai Pre Test':
                        $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                        if (!$quiz) {
                            return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                        }
                        return redirect('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id);
                        break;
                    case 'Pembelajaran': return redirect('mycourse/learn?id='.$cu->id); break;
                    case 'Kuis': 
                        $lecture = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->where('status', 'Kuis')->orderBy('course_order', 'desc')->orderBy('created_at', 'desc')->firstOrFail();
                        return redirect('mycourse/quiz?id='.$lecture->id); 
                        break;
                    case 'Selesai Kuis':
                        $lecture = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->where('status', 'Selesai Kuis')->orderBy('course_order', 'desc')->orderBy('created_at', 'desc')->firstOrFail();
                        $quiz = Quiz::where('course_id', $lecture->course_id)->where('category', 'Quiz')->whereNull('deleted_at')->first();
                        if (!$quiz) {
                            return back()->with('failed', 'Kuis belum disetting, harap hubungi Admin!');
                        }
                        return redirect('mycourse/exam_result?id='.$lecture->id.'&quiz_id='.$quiz->id);
                        break;
                    case 'Post Test': return redirect('mycourse/post?id='.$cu->id); break;
                    case 'Selesai Post Test':
                        $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Post Test')->whereNull('deleted_at')->first();
                        if (!$quiz) {
                            return back()->with('failed', 'Kuis Post Test belum disetting, harap hubungi Admin!');
                        }
                        return redirect('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id);
                        break;
                    case 'Feedback': return redirect('mycourse/survey?id='.$cu->id); break;
                    case 'Selesai': return redirect('mycourse/finished?id='.$cu->id); break;
                    default: abort(404); break;
                }
                break;

            case 'pre':
                $cu = CourseUser::with(['course', 'user'])->uuid($request->id);
                if (!is_null($cu->status) && !in_array($cu->status, ['Belum Aktif', 'Pre Test'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                $exist = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->exists();
                if (!$exist) {
                    $questions = Question::where('course_id', $cu->course_id)->orderByRaw("random()")->take($quiz->total_soal)->whereNull('deleted_at')->get();
                    if (count($questions) > 0) {
                        foreach ($questions as $key => $question) {
                            CourseUserQuestion::create([
                                'course_user_id' => $cu->id,
                                'quiz_id' => $quiz->id,
                                'question_id' => $question->id,
                                'category' => $quiz->category,
                                'order' => $key+1,
                                'question_label' => $question->label,
                                'answers' => $question->answers,
                                'correct_answer' => $question->correct_answer,
                                'poin' => 0,
                                'created_by' => session('id'),
                            ]);
                        }
                    } else {
                        return back()->with('failed', 'Soal Pre Test belum dibuat, harap hubungi Admin!');
                    }
                }
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                if ($request->has('order')) {
                    $question = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->where('order', $request->order)->whereNull('deleted_at')->firstOrFail();
                } else {
                    $question = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->firstOrFail();
                }
                if (is_null($cu->time_pre)) {
                    $cu->time_pre = $quiz->duration;
                    $cu->save();
                }
                if (is_null($cu->status) || $cu->status == 'Belum Aktif') {
                    $cu->status = 'Pre Test';
                    $cu->save();
                }
                $remaining_time = $cu->time_pre;
                return view('modules.mycourse.'.$action, compact('cu', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'learn':
                $cu = CourseUser::with(['course.contents'])->uuid($request->id);
                if (!in_array($cu->status, ['Selesai Pre Test', 'Pembelajaran', 'Selesai Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $lectures = [];
                if ($cu->course->type == 'One') {
                    $lecture = $cu;
                } else {
                    if ($request->has('lecture_id')) {
                        $lecture = CourseUser::with(['course.contents'])->uuid($request->lecture_id);
                    } else {
                        $lecture = CourseUser::with(['course.contents'])->where('course_user_id', $cu->id)->whereNull('deleted_at')->where('status', 'Pembelajaran')->orderBy('course_order')->orderBy('created_at')->first();
                        if (!$lecture) {
                            $lecture = CourseUser::with(['course.contents'])->where('course_user_id', $cu->id)->whereNull('deleted_at')->where('status', 'Belum Aktif')->orderBy('course_order')->orderBy('created_at')->firstOrFail();
                            $lecture->status = 'Pembelajaran';
                            $lecture->save();
                        }
                    }
                }

                $exist = CourseUserContent::where('course_user_id', $lecture->id)->exists();
                if (!$exist) {
                    foreach ($lecture->course->contents->toArray() as $key => $content) {
                        CourseUserContent::updateOrCreate([
                            'course_user_id' => $lecture->id,
                            'content_id' => $content['id']
                        ], [
                            'title' => $content['title'],
                            'description' => $content['description'],
                            'order' => $content['order'],
                            'type' => $content['type'],
                            'file' => $content['file'],
                            'file_size' => $content['file_size'],
                            'file_type' => $content['file_type'],
                            'duration_iframe' => $content['duration_iframe'],
                            'link' => $content['link'],
                            'created_by' => session('id'),
                            'deleted_at' => $content['deleted_at']
                        ]);
                    }
                }

                $contents = CourseUserContent::where('course_user_id', $lecture->id)->orderBy('order')->orderBy('created_at')->get();
                $item = null;
                if ($request->has('cuc_id')) {
                    $item = CourseUserContent::uuid($request->cuc_id);
                } else {
                    foreach ($contents as $key => $content) {
                        if (!$item) {
                            $item = $content;
                        }
                    }
                }

                if (!$item->is_view) {
                    $item->is_view = true;
                    $item->is_view_at = date('Y-m-d H:i:s');
                    $item->save();
                }

                $last_item_id = null;
                $index = null;
                $temps = $contents->toArray();
                foreach ($temps as $key => $temp) {
                    if ($temp['id'] == $item->id) {
                        $index = $key;
                    }
                    $last_item_id = $temp['id'];
                }

                if ($cu->course->type == 'One') {
                    if ($item->id == $last_item_id) {
                        $btn['url'] = url('mycourse/post?id='.$cu->id);
                        $btn['label'] = 'Selesai';
                        $btn['color'] = 'primary';
                    } else {
                        $btn['url'] = url('mycourse/learn?id='.$cu->id.'&lecture_id='.$lecture->id.'&cuc_id='.$temps[($index+1)]['id']);
                        $btn['label'] = 'Materi Selanjutnya';
                        $btn['color'] = 'success';
                    }
                } else {
                    if ($item->id == $last_item_id) {
                        if ($lecture->has_quiz) {
                            $btn['url'] = url('mycourse/quiz?id='.$lecture->id);
                            $btn['label'] = 'Kuis';
                            $btn['color'] = 'warning';
                        } else {
                            $next_lecture = CourseUser::where('course_user_id', $cu->id)->where('status', 'Belum Aktif')->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->first();
                            if ($next_lecture) {
                                $btn['url'] = url('mycourse/process?key='.getEncryptId('next_learn').'&lecture_id='.$lecture->id.'&next_lecture_id='.$next_lecture->id);
                                $btn['label'] = 'Pembelajaran Selanjutnya';
                                $btn['color'] = 'primary';
                            } else {
                                $btn['url'] = url('mycourse/process?key='.getEncryptId('from_learn_to_post').'&lecture_id='.$lecture->id);
                                $btn['label'] = 'Lanjut Post Test';
                                $btn['color'] = 'primary';
                            }
                        }
                    } else {
                        $btn['url'] = url('mycourse/learn?id='.$cu->id.'&lecture_id='.$lecture->id.'&cuc_id='.$temps[($index+1)]['id']);
                        $btn['label'] = 'Materi Selanjutnya';
                        $btn['color'] = 'success';
                    }
                }

                if ($cu->status == 'Selesai Pre Test' || $cu->status == 'Selesai Kuis') {
                    $cu->status = 'Pembelajaran';
                    $cu->save();
                }
                return view('modules.mycourse.'.$action, compact('cu', 'lecture', 'contents', 'item', 'btn'));
                break;

            case 'quiz':
                $lecture = CourseUser::with(['course_user'])->uuid($request->id);
                $cu = $lecture->course_user;
                if (!in_array($cu->status, ['Pembelajaran', 'Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                if (!in_array($lecture->status, ['Pembelajaran', 'Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $quiz = Quiz::where('course_id', $lecture->course_id)->where('category', 'Quiz')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis belum disetting, harap hubungi Admin!');
                }
                $exist = CourseUserQuestion::where('course_user_id', $lecture->id)->where('quiz_id', $quiz->id)->exists();
                if (!$exist) {
                    $questions = Question::where('course_id', $lecture->course_id)->whereNull('deleted_at')->orderByRaw("random()")->take($quiz->total_soal)->get();
                    if (count($questions) > 0) {
                        foreach ($questions as $key => $question) {
                            CourseUserQuestion::create([
                                'course_user_id' => $lecture->id,
                                'quiz_id' => $quiz->id,
                                'question_id' => $question->id,
                                'category' => $quiz->category,
                                'order' => $key+1,
                                'question_label' => $question->label,
                                'answers' => $question->answers,
                                'correct_answer' => $question->correct_answer,
                                'poin' => 0,
                                'created_by' => session('id'),
                            ]);
                        }
                    } else {
                        return back()->with('failed', 'Soal Kuis belum dibuat, harap hubungi Admin!');
                    }
                }
                $questions = CourseUserQuestion::where('course_user_id', $lecture->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                if ($request->has('order')) {
                    $question = CourseUserQuestion::where('course_user_id', $lecture->id)->where('quiz_id', $quiz->id)->where('order', $request->order)->whereNull('deleted_at')->firstOrFail();
                } else {
                    $question = CourseUserQuestion::where('course_user_id', $lecture->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->firstOrFail();
                }
                
                if (is_null($lecture->time_quiz)) {
                    $lecture->time_quiz = $quiz->duration;
                    $lecture->save();
                }
                if ($cu->status == 'Pembelajaran') {
                    $cu->status = 'Kuis';
                    $cu->save();
                }
                if ($lecture->status == 'Pembelajaran') {
                    $lecture->status = 'Kuis';
                    $lecture->save();
                }
                $remaining_time = $lecture->time_quiz;
                return view('modules.mycourse.'.$action, compact('cu', 'lecture', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'post':
                $cu = CourseUser::with(['course', 'user'])->uuid($request->id);
                if (!in_array($cu->status, ['Pembelajaran', 'Post Test'])) {
                    if ($cu->status == 'Selesai Kuis') {
                        $ongoing = CourseUser::where('course_user_id', $cu->id)->whereNotIn('status', ['Selesai Kuis', 'Pembelajaran Selesai'])->whereNull('deleted_at')->exists();
                        if ($ongoing) {
                            return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                        }
                    } else {
                        return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                    }                    
                }
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Post Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Post Test belum disetting, harap hubungi Admin!');
                }
                $exist = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->exists();
                if (!$exist) {
                    $questions = Question::where('course_id', $cu->course_id)->whereNull('deleted_at')->orderByRaw("random()")->take($quiz->total_soal)->get();
                    if (count($questions) > 0) {
                        foreach ($questions as $key => $question) {
                            CourseUserQuestion::create([
                                'course_user_id' => $cu->id,
                                'quiz_id' => $quiz->id,
                                'question_id' => $question->id,
                                'category' => $quiz->category,
                                'order' => $key+1,
                                'question_label' => $question->label,
                                'answers' => $question->answers,
                                'correct_answer' => $question->correct_answer,
                                'poin' => 0,
                                'created_by' => session('id'),
                            ]);
                        }
                    } else {
                        return back()->with('failed', 'Soal Post Test belum dibuat, harap hubungi Admin!');
                    }
                }
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                if ($request->has('order')) {
                    $question = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->where('order', $request->order)->whereNull('deleted_at')->firstOrFail();
                } else {
                    $question = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->firstOrFail();
                }
                // dd($cu->toArray());
                if (is_null($cu->time_post)) {
                    $cu->time_post = $quiz->duration;
                    $cu->save();
                }
                if ($cu->status == 'Pembelajaran' || $cu->status == 'Selesai Kuis') {
                    $cu->status = 'Post Test';
                    $cu->save();
                }
                $remaining_time = $cu->time_post;
                return view('modules.mycourse.'.$action, compact('cu', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'exam_result':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                $quiz = Quiz::uuid($request->quiz_id);
                $data['right_answer'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->whereColumn('correct_answer', '=', 'user_answer')->count();
                $data['wrong_answer'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->whereColumn('correct_answer', '!=', 'user_answer')->count();
                $data['total_poin'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->sum('poin');

                $data['title'] = 'Congratulation! '.session('name');
                $data['description'] = 'Selamat kamu telah menyelesaikan '.$quiz->category.' ('.$cu->course->title.') dengan baik.';
                switch ($quiz->category) {
                    case 'Pre Test': 
                        $cu->score_pre = $data['total_poin']; 
                        $data['btn_url'] = url('mycourse/learn?id='.$cu->id);
                        $data['btn_label'] = 'Lanjut Materi Pembelajaran';
                        break;

                    case 'Post Test': 
                        $cu->score_post = $data['total_poin'];
                        if ($cu->course->type == 'Many' && $data['total_poin'] < $quiz->score_min) {
                            $data['title'] = 'Mohon maaf Anda Tidak Lulus!';
                            $data['description'] = 'Anda harus mendapatkan nilai Post Test ('.$cu->course->title.') minimal '.$quiz->score_min.' untuk Lulus.';
                            if ($cu->not_pass >= 2) {
                                $data['description'] .= ' Silahkan Anda untuk mengulangi pelatihan lagi dari tahap awal (Pre Test).';
                                $data['btn_url'] = url('mycourse/not_pass?act='.getEncryptId('restart').'&id='.$cu->id);
                                $data['btn_label'] = 'Pelatihan Ulang Dari Tahap Awal (Pre Test)';
                            } else {
                                $data['description'] .= ' Anda diberikan kesempatan 1 (satu) kali lagi untuk melakukan Post Test ulang. Jika Anda Tidak Lulus kedua kalinya maka Anda diharuskan untuk mengulangi pelatihan dari tahap awal.';
                                $data['btn_url'] = url('mycourse/not_pass?act='.getEncryptId('repost').'&id='.$cu->id);
                                $data['btn_label'] = 'Post Test Ulang';
                            }
                        } else {
                            $data['btn_url'] = url('mycourse/survey?id='.$cu->id);
                            $data['btn_label'] = 'Berikan Feedback Pelatihan';
                        }
                        break;

                    case 'Quiz': 
                        $cu->score_quiz = $data['total_poin'];
                        $next_cu = CourseUser::where('course_user_id', $cu->course_user_id)->where('status', 'Belum Aktif')->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->first();
                        if ($next_cu) {
                            $data['btn_url'] = url('mycourse/learn?id='.$next_cu->course_user_id);
                            $data['btn_label'] = 'Lanjut Materi Pembelajaran Berikutnya';
                        } else {
                            $ongoing = CourseUser::where('course_user_id', $cu->course_user_id)->whereNotIn('status', ['Selesai Kuis', 'Pembelajaran Selesai'])->whereNull('deleted_at')->exists();
                            if ($ongoing) {
                                abort(404);
                            } else {
                                $data['btn_url'] = url('mycourse/post?id='.$cu->course_user_id);
                                $data['btn_label'] = 'Lanjut Post Test';
                            }
                        }
                        break;

                    default:
                        abort(404);
                        break;
                }
                $cu->save();
                return view('modules.mycourse.'.$action, compact('cu', 'quiz', 'data'));
                break;

            case 'answer_save':
                $request->validate([
                    'option' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                DB::beginTransaction();
                try {
                    $cu = CourseUser::uuid($request->cu_id);
                    $item = CourseUserQuestion::uuid($request->cuq_id);

                    $total_question = CourseUserQuestion::where('course_user_id', $item->course_user_id)->where('quiz_id', $item->quiz_id)->whereNull('deleted_at')->count();
                    $quality = 100 / $total_question;

                    $item->user_answer = $request->option;
                    $item->user_answer_at = date('Y-m-d H:i:s');
                    $item->poin = ($request->option == $item->correct_answer) ? $quality : 0;
                    $item->updated_by = session('id');
                    $item->save();

                    $total_poin = CourseUserQuestion::where('course_user_id', $item->course_user_id)->where('quiz_id', $item->quiz_id)->whereNull('deleted_at')->sum('poin');
                    $path = 'pre';
                    switch ($request->category) {
                        case 'Pre Test': 
                            $cu->time_pre = $request->quiz_time;
                            $cu->score_pre = $total_poin;
                            $path = 'pre';
                            break;

                        case 'Post Test': 
                            $cu->time_post = $request->quiz_time;
                            $cu->score_post = $total_poin;
                            $path = 'post';
                            break;

                        case 'Quiz': 
                            $cu->time_quiz = $request->quiz_time;
                            $cu->score_quiz = $total_poin;
                            $path = 'quiz';
                            break;
                    }
                    $cu->save();

                    if ($item->order == $total_question) {
                        $quiz = Quiz::uuid($item->quiz_id);
                        if ($total_poin >= $quiz->score_min) {
                            $exam_result = 'Lulus';
                        } else {
                            $exam_result = 'Tidak Lulus';
                        }
                        switch ($request->category) {
                            case 'Pre Test': $cu->update(['status' => 'Selesai Pre Test', 'exam_result_pre' => $exam_result]); break;
                            case 'Post Test':
                                $temp['status'] = 'Selesai Post Test';
                                $temp['exam_result_post'] = $exam_result;
                                if ($total_poin < $quiz->score_min) {
                                    $temp['not_pass'] = $cu->not_pass + 1;
                                }
                                $cu->update($temp);
                                break;
                            case 'Quiz': 
                                $cu->update(['status' => 'Selesai Kuis', 'exam_result_quiz' => $exam_result]); 
                                CourseUser::where('id', $cu->course_user_id)->update(['status' => 'Selesai Kuis']);
                                break;
                        }
                        $redirect = 'mycourse/exam_result?id='.$cu->id.'&quiz_id='.$item->quiz_id;
                    } else {
                        $redirect = 'mycourse/'.$path.'?id='.$cu->id.'&order='.($item->order+1);
                    }
                    DB::commit();
                    return redirect($redirect);
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'remaining_time_update':
                try {
                    $data = CourseUser::uuid($request->id);
                    switch ($request->category) {
                        case 'Pre Test': $data->time_pre = $request->time; break;
                        case 'Post Test': $data->time_post = $request->time; break;
                        case 'Quiz': $data->time_quiz = $request->time; break;
                    }
                    $data->save();

                    return response()->json([
                        'status' => 'OK',
                        'message' => 'Successfully.',
                    ]);
                } catch (\Exception $e) {
                    return response()->json(['status' => 'ERROR', 'message' => $e->getMessage()]);
                }
                break;

            case 'auto_submit':
                try {
                    $cu = CourseUser::uuid($request->id);
                    $quiz = Quiz::uuid($request->quiz_id);

                    $total_poin = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->sum('poin');
                    switch ($quiz->category) {
                        case 'Pre Test': 
                            $cu->time_pre = $request->time;
                            $cu->score_pre = $total_poin;
                            if ($total_poin >= $quiz->score_min) {
                                $cu->exam_result_pre = 'Lulus';
                            } else {
                                $cu->exam_result_pre = 'Tidak Lulus';
                            }
                            $cu->status = 'Selesai Pre Test';
                            $cu->save();
                            break;

                        case 'Post Test': 
                            $cu->time_post = $request->time;
                            $cu->score_post = $total_poin;
                            if ($total_poin >= $quiz->score_min) {
                                $cu->exam_result_post = 'Lulus';
                            } else {
                                $not_pass = $cu->not_pass;
                                $cu->not_pass = $not_pass + 1;
                                $cu->exam_result_post = 'Tidak Lulus';
                            }
                            $cu->status = 'Selesai Post Test';
                            $cu->save();
                            break;

                        case 'Quiz': 
                            $cu->time_quiz = $request->time;
                            $cu->score_quiz = $total_poin;
                            if ($total_poin >= $quiz->score_min) {
                                $cu->exam_result_quiz = 'Lulus';
                            } else {
                                $cu->exam_result_quiz = 'Tidak Lulus';
                            }
                            $cu->status = 'Selesai Kuis';
                            $cu->save();
                            CourseUser::where('id', $cu->course_user_id)->update(['status' => 'Selesai Kuis']);
                            break;
                        
                        default: abort(404); break;
                    }

                    $redirect = url('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id);

                    return response()->json([
                        'status' => true,
                        'message' => 'Successfully.',
                        'score' => number_format($total_poin, 0),
                        'link' => $redirect
                    ]);
                } catch (\Exception $e) {
                    return response()->json(['status' => 'ERROR', 'message' => $e->getMessage()]);
                }
                break;

            case 'survey':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                if (!in_array($cu->status, ['Selesai Post Test', 'Feedback'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $exist = CourseUserSurvey::where('course_user_id', $cu->id)->exists();
                if (!$exist) {
                    $surveys = Survey::whereNull('deleted_at')->where('course_id', $cu->course_id)->orderBy('order')->get();
                    if (count($surveys) == 0) {
                        return back()->with('failed', 'Belum ada master data survey di pelatihan <b>'.$cu->course->title.'</b>. Harap hubungi Admin!');
                    }
                    foreach ($surveys as $key => $survey) {
                        CourseUserSurvey::updateOrCreate([
                            'course_user_id' => $cu->id,
                            'survey_id' => $survey->id
                        ]);
                    }
                }
                $items = CourseUserSurvey::with(['survey'])->where('course_user_id', $cu->id)->orderBy('created_at')->get();
                if ($cu->status == 'Selesai Post Test') {
                    $cu->status = 'Feedback';
                    $cu->save();
                }
                return view('modules.mycourse.'.$action, compact('cu', 'items'));
                break;

            case 'survey_submit':
                $cu = CourseUser::uuid($request->id);
                $total = 0;
                $divider = 0;
                foreach ($request->poin as $id => $poin) {
                    if ($poin) {
                        CourseUserSurvey::where('id', $id)->update(['poin' => $poin]);
                        $total += (int) $poin;
                        $divider++;
                    } else {
                        $cus = CourseUserSurvey::with(['survey'])->uuid($id);
                        return back()->with('failed', 'Rating pada <b>'.$cus->survey->label.'</b> wajib diisi!')->withInput();
                    }
                }

                $request->validate([
                    'feedback' => 'required',
                ], [
                    'required' => 'Wajib diisi!',
                ]);

                if ($divider == 0) {
                    $rating = 0;
                } else {
                    $rating = ($total / $divider);
                }
                $cu->rating = $rating;
                $cu->feedback = getTextSanitation($request->feedback);
                $cu->feedback_at = date('Y-m-d H:i:s');
                $cu->feedback_secret = $request->has('feedback_secret') ? true : false;
                $cu->certificate = true;
                $cu->status = 'Selesai';

                if (!$cu->certificate_number) {
                    $generator = GeneratorCertificate::where('year', date('Y'))->whereNull('deleted_at')->first();
                    if (!$generator) {
                        $generator = GeneratorCertificate::create([
                            'year' => date('Y'),
                            'start' => 1,
                            'last' => 0,
                            'created_by' => session('id'),
                        ]);
                    }
                    $last = $generator->last + 1;
                    $number = trim(sprintf("%03s\n", $last));
                    $certificate_number = $number.'/PINTERSMKPO/DITWASDAR PO BPOM/'.$generator->year;
                    $cu->certificate_number = $certificate_number;
                    $generator->last = $last;
                    $generator->updated_by = session('id');
                    $generator->save();
                }

                $cu->save();
                return redirect('mycourse/finished?id='.$cu->id);
                break;

            case 'finished':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                if (!in_array($cu->status, ['Selesai'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                return view('modules.mycourse.'.$action, compact('cu'));
                break;

            case 'certificate':
                $cu               = CourseUser::with(['course', 'user'])->uuid($request->id);
                // Only the certificate owner and administrators may open it.
                if ((string) $cu->user_id !== (string) session('id') && !isAdmin()) {
                    abort(403);
                }
                $course           = $cu->course;
                $title            = $course->title;
                $number           = $cu->certificate_number;
                $name             = $cu->user->name;
                $signer_position  = $course->certificate_signer_position;
                $signer_name      = $course->certificate_signer_name;
                $feedback_created = date('Y-m-d', strtotime($cu->feedback_at));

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
                } else {
                    return back()->with('failed', 'Template Sertifikat belum disetting, harap hubungi Admin!');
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

                $pdf = Pdf::loadView('modules.mycourse.certificate', compact('title', 'number', 'name', 'logo', 'bg', 'sign', 'stamp', 'signer_position', 'signer_name', 'feedback_created', 'contents', 'stamp1_top'))->setPaper('a4', 'landscape')->setOptions(['dpi' => 300, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true]);
                return $pdf->stream('Sertifikat '.$title.'.pdf');
                break;

            case 'process':
                $key = getDecryptId($request->key);
                DB::beginTransaction();
                try {
                    switch ($key) {
                        case 'next_learn':
                            $lecture = CourseUser::uuid($request->lecture_id);
                            $lecture->status = 'Pembelajaran Selesai';
                            $lecture->save();

                            $next_lecture = CourseUser::uuid($request->next_lecture_id);
                            $next_lecture->status = 'Pembelajaran';
                            $next_lecture->save();

                            $cu = CourseUser::where('id', $lecture->course_user_id)->first();
                            $cu->status = 'Pembelajaran';
                            $cu->save();

                            DB::commit();
                            return redirect('mycourse/learn?id='.$cu->id);
                            break;

                        case 'from_learn_to_post':
                            $lecture = CourseUser::uuid($request->lecture_id);
                            $lecture->status = 'Pembelajaran Selesai';
                            $lecture->save();

                            $cu = CourseUser::where('id', $lecture->course_user_id)->first();
                            $cu->status = 'Post Test';
                            $cu->save();

                            DB::commit();
                            return redirect('mycourse/post?id='.$cu->id);
                            break;
                        
                        default:
                            abort(404);
                            break;
                    }
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'not_pass':
                $act = getDecryptId($request->act);
                $cu = CourseUser::with(['course'])->uuid($request->id);
                DB::beginTransaction();
                try {
                    if ($act == 'repost') {
                        $cu->status = 'Post Test';
                        $cu->time_post = null;
                        $cu->score_post = null;
                        $cu->exam_result_post = null;
                        $cu->save();

                        CourseUserQuestion::where('course_user_id', $cu->id)->where('category', 'Post Test')->delete();

                        DB::commit();
                        return redirect('mycourse/post?id='.$cu->id);
                    } elseif ($act == 'restart') {
                        CourseUserHistory::create([
                            'course_user_id' => $cu->id,
                            'time_pre' => $cu->time_pre,
                            'time_post' => $cu->time_post,
                            'score_pre' => $cu->score_pre,
                            'score_post' => $cu->score_post,
                            'exam_result_pre' => $cu->exam_result_pre,
                            'exam_result_post' => $cu->exam_result_post,
                            'learning_to' => $cu->learning_amount,
                        ]);

                        $cu->status = 'Pre Test';
                        $cu->time_pre = null;
                        $cu->time_post = null;
                        $cu->time_quiz = null;
                        $cu->score_pre = null;
                        $cu->score_post = null;
                        $cu->score_quiz = null;
                        $cu->exam_result_pre = null;
                        $cu->exam_result_post = null;
                        $cu->exam_result_quiz = null;
                        $cu->not_pass = 0;
                        $cu->learning_amount = $cu->learning_amount + 1;
                        $cu->save();
                        CourseUser::where('course_user_id', $cu->id)->update([
                            'status' => 'Belum Aktif',
                            'time_pre' => null,
                            'time_post' => null,
                            'time_quiz' => null,
                            'score_pre' => null,
                            'score_post' => null,
                            'score_quiz' => null,
                            'exam_result_pre' => null,
                            'exam_result_post' => null,
                            'exam_result_quiz' => null,
                            'not_pass' => 0,
                        ]);

                        CourseUserContent::where('course_user_id', $cu->id)->delete();
                        CourseUserQuestion::where('course_user_id', $cu->id)->delete();

                        $subs = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->get();
                        foreach ($subs as $key => $sub) {
                            if ($key == 0) {
                                $sub->status = 'Pembelajaran';
                                $sub->save();
                            }
                            CourseUserContent::where('course_user_id', $sub->id)->delete();
                            CourseUserQuestion::where('course_user_id', $sub->id)->delete();
                        }

                        DB::commit();
                        return redirect('mycourse/pre?id='.$cu->id);
                    } else {
                        abort(404);
                    }
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'pdf':
                abort(404);
                $path = 'img/certificate-bg-1.jpg';
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $bg = 'data:image/'.$type.';base64,'.base64_encode($data);

                $path = 'img/logo.png';
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $logo = 'data:image/'.$type.';base64,'.base64_encode($data);

                $path = 'img/smkpo.png';
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $ttd = 'data:image/'.$type.';base64,'.base64_encode($data);

                $pdf = Pdf::loadView('modules.mycourse.pdf', compact('bg', 'logo', 'ttd'))->setPaper('a4', 'landscape')->setOptions(['dpi' => 300, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true]);
                return $pdf->stream('Uji Coba Sertifikat.pdf');
                break;

            case 'preview-pre':
                $cu = CourseUser::uuid($request->id);
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                
                return view('modules.mycourse.preview.pre', compact('cu','questions'));
                break;

            case 'preview-materi':
                $cu = CourseUser::with(['course.contents'])->uuid($request->id);
                $lectures = [];
                if ($cu->course->type == 'One') {
                    $lecture = $cu;
                } else {
                    if ($request->has('lecture_id')) {
                        $lecture = CourseUser::with(['course.contents'])->uuid($request->lecture_id);
                    } else {
                        $lecture = CourseUser::with(['course.contents'])->where('course_user_id', $cu->id)->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->firstOrFail();
                    }
                }

                $contents = CourseUserContent::where('course_user_id', $lecture->id)->orderBy('order')->orderBy('created_at')->get();
                $item = null;
                if ($request->has('cuc_id')) {
                    $item = CourseUserContent::uuid($request->cuc_id);
                } else {
                    foreach ($contents as $key => $content) {
                        if (!$item) {
                            $item = $content;
                        }
                    }
                }

                $last_item_id = null;
                $index = null;
                $temps = $contents->toArray();
                foreach ($temps as $key => $temp) {
                    if ($temp['id'] == $item->id) {
                        $index = $key;
                    }
                    $last_item_id = $temp['id'];
                }

                $btn['prev']['url'] = null;
                $btn['prev']['label'] = null;
                $btn['prev']['color'] = null;
                $btn['next']['url'] = null;
                $btn['next']['label'] = null;
                $btn['next']['color'] = null;
                if ($cu->course->type != 'One') {
                    $prev_lecture = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->where('course_order', '<', $lecture->course_order)->orderBy('course_order', 'desc')->orderBy('created_at', 'desc')->first();
                    if ($prev_lecture) {
                        $btn['prev']['url'] = url('mycourse/preview-materi?id='.$cu->id.'&lecture_id='.$prev_lecture->id);
                        $btn['prev']['label'] = 'Pembelajaran Sebelumnya';
                        $btn['prev']['color'] = 'warning';
                    }

                    $next_lecture = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')->where('course_order', '>', $lecture->course_order)->orderBy('course_order')->orderBy('created_at')->first();
                    if ($next_lecture) {
                        $btn['next']['url'] = url('mycourse/preview-materi?id='.$cu->id.'&lecture_id='.$next_lecture->id);
                        $btn['next']['label'] = 'Pembelajaran Selanjutnya';
                        $btn['next']['color'] = 'primary';
                    }
                }
                return view('modules.mycourse.preview.materi', compact('cu', 'lecture', 'contents', 'item', 'btn'));
                break;

            case 'preview-post':
                $cu = CourseUser::uuid($request->id);
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Post Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                return view('modules.mycourse.preview.post', compact('cu','questions'));
                break;

            default:
                abort(404);
                break;
        }
    }
}