<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CourseUser;
use App\Models\Content;
use App\Models\Quiz;
use App\Models\CourseUserQuestion;
use App\Models\Survey;
use App\Models\CourseUserSurvey;
use App\Models\CourseUserContent;
use App\Models\CourseUserHistory;
use App\Models\GeneratorCertificate;
use App\Services\Exam\PostTestPolicy;
use App\Services\Exam\QuestionDraw;
use App\Services\Learning\ContentFile;
use App\Services\Learning\LearningGate;
use App\Services\Learning\Recertification;
use App\Services\Upload\PrivateUploadFile;
use App\Support\MyCourseCard;
use App\Services\Storage\CertificateAssets;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class MyCourseController extends Controller
{
    /**
     * Status of the course_users row while an exam is open and after it is
     * submitted (Quiz: the sub-course row).
     */
    private const EXAM_STATUS = [
        'Pre Test' => ['ongoing' => 'Pre Test', 'finished' => 'Selesai Pre Test'],
        'Post Test' => ['ongoing' => 'Post Test', 'finished' => 'Selesai Post Test'],
        'Quiz' => ['ongoing' => 'Kuis', 'finished' => 'Selesai Kuis'],
    ];

    /**
     * Remaining time (seconds, shown by the exam page) and server-side deadline
     * of each exam, on the course_users row of the attempt.
     */
    private const EXAM_TIME = [
        'Pre Test' => ['time' => 'time_pre', 'deadline' => 'pre_deadline_at'],
        'Post Test' => ['time' => 'time_post', 'deadline' => 'post_deadline_at'],
        'Quiz' => ['time' => 'time_quiz', 'deadline' => 'quiz_deadline_at'],
    ];

    /**
     * An answer sent this many seconds after the deadline is still accepted
     * (network delay between the last click and the request reaching the server).
     */
    private const EXAM_GRACE_SECONDS = 10;

    private const LOCKED_MESSAGE = 'Selesaikan materi sebelumnya terlebih dahulu.';

    private const TIME_UP_MESSAGE = 'Waktu ujian sudah habis. Jawaban yang dikirim setelah waktu habis tidak disimpan.';

    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['answer_save', 'remaining_time_update', 'auto_submit', 'survey_submit', 'content_done', 'process']);
        switch ($action) {
            case 'index':
                $q = getSearchText($request->q);

                $query = ""; $queryBindings = [];
                if (!is_null($q)) {
                    $query .= " and (c.title ilike ? or c.description ilike ? or r.label ilike ?)";
                    $like = getLikePattern($q);
                    $queryBindings = [$like, $like, $like];
                }

                $tab = MyCourseCard::tab($request->query('tab'));

                try {
                    $base = fn () => DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("cu.deleted_at is null and c.deleted_at is null and cu.course_user_id is null and cu.user_id=?".$query, array_merge([session('id')], $queryBindings));

                    // Tab counts follow the search, so they always match the list below.
                    $totals = $base()->selectRaw("count(*) as all_count, sum(case when cu.status = ? then 1 else 0 end) as done_count", [MyCourseCard::STATUS_DONE])->first();
                    $counts = [
                        MyCourseCard::TAB_ALL => (int) $totals->all_count,
                        MyCourseCard::TAB_ONGOING => (int) $totals->all_count - (int) $totals->done_count,
                        MyCourseCard::TAB_DONE => (int) $totals->done_count,
                    ];

                    $list = $base();
                    if ($tab === MyCourseCard::TAB_DONE) {
                        $list->where('cu.status', MyCourseCard::STATUS_DONE);
                    } elseif ($tab === MyCourseCard::TAB_ONGOING) {
                        $list->where(fn ($w) => $w->whereNull('cu.status')->orWhere('cu.status', '<>', MyCourseCard::STATUS_DONE));
                    }
                    $items = $list
                        ->selectRaw("cu.id,c.id as cu_id, c.title, c.description, c.image, c.published_at, cu.created_at, cu.status, cu.certificate_number, r.label as category")
                        ->orderBy('cu.created_at', 'desc')
                        ->paginate(10)
                        ->withQueryString();

                    // Same progress numbers as the dashboard and the learning page.
                    // Fixed number of queries, whatever the number of cards and sub-courses.
                    $cards = CourseUser::with('course')->whereIn('id', $items->pluck('id'))->get();
                    $progress = app(LearningGate::class)->progressMany($cards);
                    // "Wajib Diulang" badge and "Ambil Ulang" button (courses that must be taken again).
                    $recert = Recertification::states($cards);
                    // Has the participant enrolled at all (for the empty state)?
                    $hasAny = $counts[MyCourseCard::TAB_ALL] > 0 || (!is_null($q) && DB::table('course_users as cu')
                        ->join('courses as c', 'c.id', '=', 'cu.course_id')
                        ->whereRaw('cu.deleted_at is null and c.deleted_at is null and cu.course_user_id is null and cu.user_id=?', [session('id')])
                        ->exists());

                    return view('modules.mycourse.'.$action, compact('items', 'q', 'tab', 'counts', 'progress', 'hasAny', 'recert'));
                } catch (\Exception $e) {
                    report($e);
                    // Back to the plain list once (search/tab dropped); never redirect the plain list to itself.
                    if ($request->query()) {
                        return redirect('mycourse/index')->with('failed', 'Daftar pelatihan tidak dapat dimuat dengan filter tersebut. Silakan coba lagi.');
                    }
                    abort(500);
                }
                break;

            case 'start':
                $cu = CourseUser::uuid($request->id);
                $this->authorizeCourseUser($cu);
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
                    case 'Feedback':
                        if (PostTestPolicy::failed($cu)) {
                            return $this->postTestResult($cu);
                        }
                        return redirect('mycourse/survey?id='.$cu->id);
                        break;
                    case 'Selesai': return redirect('mycourse/finished?id='.$cu->id); break;
                    default: abort(404); break;
                }
                break;

            case 'pre':
                $cu = CourseUser::with(['course', 'user'])->uuid($request->id);
                $this->authorizeCourseUser($cu);
                if (!is_null($cu->status) && !in_array($cu->status, ['Belum Aktif', 'Pre Test'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                if (!QuestionDraw::ensure($cu, $quiz, $cu->course_id, session('id'))) {
                    return back()->with('failed', 'Soal Pre Test belum dibuat, harap hubungi Admin!');
                }
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                $question = $this->currentQuestion($questions, $request);
                $remaining_time = max(0, $this->syncExamTime($cu, 'Pre Test', $quiz->duration));
                if (is_null($cu->status) || $cu->status == 'Belum Aktif') {
                    $cu->status = 'Pre Test';
                }
                $cu->save();
                return view('modules.mycourse.'.$action, compact('cu', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'learn':
                $cu = CourseUser::with(['course.contents'])->uuid($request->id);
                $this->authorizeCourseUser($cu);
                if (!in_array($cu->status, ['Selesai Pre Test', 'Pembelajaran', 'Selesai Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $gate = app(LearningGate::class);
                if ($cu->course->type == 'One') {
                    $lecture = $cu;
                } else {
                    if ($request->has('lecture_id')) {
                        $lecture = CourseUser::with(['course.contents'])->uuid($request->lecture_id);
                        $this->authorizeCourseUser($lecture);
                        $this->abortUnlessPartOf($lecture, $cu);
                        // Only the sub-course being learned and the finished ones (review).
                        if (!in_array($lecture->status, array_merge(['Pembelajaran'], LearningGate::FINISHED_LECTURE), true)) {
                            return redirect('mycourse/learn?id='.$cu->id)->with('failed', self::LOCKED_MESSAGE);
                        }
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
                            'duration_video' => $content['duration_video'] ?? null,
                            'link' => $content['link'],
                            'created_by' => session('id'),
                            'deleted_at' => $content['deleted_at']
                        ]);
                    }
                }

                $contents = $gate->contents($lecture);
                $item = null;
                if ($request->has('cuc_id')) {
                    $item = CourseUserContent::uuid($request->cuc_id);
                    if ((string) $item->course_user_id !== (string) $lecture->id) {
                        abort(404);
                    }
                    // Opening a later content (e.g. by editing the URL) leads back to the first open one.
                    if (!$gate->canOpen($contents, $item)) {
                        $open = $gate->firstOpen($contents);
                        return redirect($this->learnUrl($cu, $lecture, $open))->with('failed', self::LOCKED_MESSAGE);
                    }
                } else {
                    $item = $gate->firstOpen($contents) ?? $contents->first();
                }

                if ($item && !$item->is_view) {
                    $item->is_view = true;
                    $item->is_view_at = date('Y-m-d H:i:s');
                    $item->save();
                }

                if ($cu->status == 'Selesai Pre Test' || $cu->status == 'Selesai Kuis') {
                    $cu->status = 'Pembelajaran';
                    $cu->save();
                }

                $nav = $this->learnNavigation($cu, $lecture, $contents, $item);
                $btn = $nav['next'];
                $prev = $nav['prev'];
                $progress = $gate->progress($cu);
                $completion = [
                    'done' => $item ? (bool) $item->is_done : true,
                    'remaining' => $item ? $gate->remainingSeconds($item) : 0,
                    'video_ratio' => LearningGate::VIDEO_DONE_RATIO,
                ];
                return view('modules.mycourse.'.$action, compact('cu', 'lecture', 'contents', 'item', 'btn', 'prev', 'progress', 'completion'));
                break;

            case 'content_done':
                $item = CourseUserContent::uuid($request->cuc_id);
                $lecture = CourseUser::with(['course'])->findOrFail($item->course_user_id);
                $this->authorizeCourseUser($lecture);
                $cu = $lecture->course_user_id ? CourseUser::with(['course'])->findOrFail($lecture->course_user_id) : $lecture;
                $gate = app(LearningGate::class);
                $contents = $gate->contents($lecture);

                $error = null;
                if (!in_array($cu->status, ['Selesai Pre Test', 'Pembelajaran', 'Selesai Kuis'], true)
                    || ($lecture->course_user_id && !in_array($lecture->status, array_merge(['Pembelajaran'], LearningGate::FINISHED_LECTURE), true))) {
                    $error = 'Anda tidak dapat mengakses halaman ini!';
                    $check = ['remaining' => 0];
                } elseif (!$gate->canOpen($contents, $item)) {
                    $error = self::LOCKED_MESSAGE;
                    $check = ['remaining' => 0];
                } else {
                    $check = $gate->completionCheck($item);
                    $error = $check['ok'] ? null : $check['message'];
                }

                if ($error !== null) {
                    if ($request->expectsJson()) {
                        return response()->json(['done' => false, 'message' => $error, 'remaining' => $check['remaining']], 422);
                    }
                    return redirect($this->learnUrl($cu, $lecture, $item))->with('failed', $error);
                }

                $gate->markDone($item);
                if ($request->expectsJson()) {
                    return response()->json(['done' => true]);
                }

                // "Tandai selesai & lanjut": straight to the next content, or to the next
                // step when it is a page (Kuis/Post Test); otherwise back to this content.
                $nav = $this->learnNavigation($cu, $lecture, $gate->contents($lecture), $item->fresh());
                $next = $nav['next'];
                $target = ($next['url'] && $next['method'] === 'get') ? $next['url'] : $this->learnUrl($cu, $lecture, $item);
                return redirect($target)->with('success', 'Materi <b>'.e($item->title).'</b> selesai.');
                break;

            case 'file':
                // Training materials are private: only the participant who opened the
                // content (and admins, for Preview Materi) can load the file.
                $item = CourseUserContent::uuid($request->cuc_id);
                $lecture = CourseUser::findOrFail($item->course_user_id);
                $this->authorizeCourseUser($lecture, true);
                if (!isAdmin() && !$item->is_view) {
                    abort(403);
                }
                return app(ContentFile::class)->response($item->file);
                break;

            case 'quiz':
                $lecture = CourseUser::with(['course_user'])->uuid($request->id);
                $this->authorizeCourseUser($lecture);
                $cu = $lecture->course_user;
                if (!in_array($cu->status, ['Pembelajaran', 'Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                if (!in_array($lecture->status, ['Pembelajaran', 'Kuis'])) {
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                // The quiz opens after every content of the sub-course is done.
                if ($lecture->status == 'Pembelajaran' && !app(LearningGate::class)->lectureDone($lecture)) {
                    return redirect('mycourse/learn?id='.$cu->id.'&lecture_id='.$lecture->id)->with('failed', self::LOCKED_MESSAGE);
                }
                $quiz = Quiz::where('course_id', $lecture->course_id)->where('category', 'Quiz')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis belum disetting, harap hubungi Admin!');
                }
                if (!QuestionDraw::ensure($lecture, $quiz, $lecture->course_id, session('id'))) {
                    return back()->with('failed', 'Soal Kuis belum dibuat, harap hubungi Admin!');
                }
                $questions = CourseUserQuestion::where('course_user_id', $lecture->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                $question = $this->currentQuestion($questions, $request);
                
                $remaining_time = max(0, $this->syncExamTime($lecture, 'Quiz', $quiz->duration));
                $lecture->save();
                if ($cu->status == 'Pembelajaran') {
                    $cu->status = 'Kuis';
                    $cu->save();
                }
                if ($lecture->status == 'Pembelajaran') {
                    $lecture->status = 'Kuis';
                    $lecture->save();
                }
                return view('modules.mycourse.'.$action, compact('cu', 'lecture', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'post':
                $cu = CourseUser::with(['course', 'user'])->uuid($request->id);
                $this->authorizeCourseUser($cu);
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
                // The Post Test opens after every content (One) or every sub-course (Many).
                if ($cu->status == 'Pembelajaran') {
                    $gate = app(LearningGate::class);
                    $ready = $cu->course->type == 'One' ? $gate->lectureDone($cu) : $gate->otherLecturesFinished($cu);
                    if (!$ready) {
                        return redirect('mycourse/learn?id='.$cu->id)->with('failed', 'Selesaikan semua materi terlebih dahulu sebelum Post Test.');
                    }
                }
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Post Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Post Test belum disetting, harap hubungi Admin!');
                }
                if (!QuestionDraw::ensure($cu, $quiz, $cu->course_id, session('id'))) {
                    return back()->with('failed', 'Soal Post Test belum dibuat, harap hubungi Admin!');
                }
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                $question = $this->currentQuestion($questions, $request);
                $remaining_time = max(0, $this->syncExamTime($cu, 'Post Test', $quiz->duration));
                if ($cu->status == 'Pembelajaran' || $cu->status == 'Selesai Kuis') {
                    $cu->status = 'Post Test';
                }
                $cu->save();
                return view('modules.mycourse.'.$action, compact('cu', 'quiz', 'questions', 'question', 'remaining_time'));
                break;

            case 'exam_result':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                $this->authorizeCourseUser($cu, true);
                $quiz = Quiz::uuid($request->quiz_id);
                // Only the quizzes of this enrolment: Pre/Post Test of the course, Kuis of a sub-course.
                $expected = is_null($cu->course_user_id) ? ['Pre Test', 'Post Test'] : ['Quiz'];
                if ((string) $quiz->course_id !== (string) $cu->course_id || !in_array($quiz->category, $expected, true)) {
                    abort(404);
                }
                $data['right_answer'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->whereColumn('correct_answer', '=', 'user_answer')->count();
                $data['wrong_answer'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->whereColumn('correct_answer', '!=', 'user_answer')->count();
                $data['total_poin'] = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->sum('poin');

                $data['title'] = 'Congratulation! '.session('name');
                $data['description'] = 'Selamat kamu telah menyelesaikan '.$quiz->category.' ('.$cu->course->title.') dengan baik.';
                switch ($quiz->category) {
                    case 'Pre Test': 
                        $data['btn_url'] = url('mycourse/learn?id='.$cu->id);
                        $data['btn_label'] = 'Lanjut Materi Pembelajaran';
                        break;

                    case 'Post Test': 
                        $failed = PostTestPolicy::failed($cu)
                            || (is_null($cu->exam_result_post) && !PostTestPolicy::passed($data['total_poin'], $quiz->score_min));
                        if ($failed) {
                            $data['title'] = 'Mohon maaf Anda Tidak Lulus!';
                            $data['description'] = 'Anda harus mendapatkan nilai Post Test ('.$cu->course->title.') minimal '.$quiz->score_min.' untuk Lulus.';
                            $maxRetry = PostTestPolicy::maxRetry($cu);
                            $data['retry_max'] = $maxRetry;
                            $data['retry_left'] = PostTestPolicy::retakesLeft($cu);
                            $data['attempt'] = max(1, (int) $cu->not_pass);
                            $data['attempt_max'] = $maxRetry + 1;
                            if (PostTestPolicy::mayRetake($cu)) {
                                $data['description'] .= ' Anda masih memiliki '.$data['retry_left'].' dari '.$maxRetry.' kesempatan Post Test ulang (percobaan '.$data['attempt'].' dari '.$data['attempt_max'].'). Jika seluruh kesempatan habis dan masih Tidak Lulus, Anda wajib mengulangi pelatihan dari tahap awal (Pre Test).';
                                $data['btn_url'] = url('mycourse/not_pass?act='.getEncryptId('repost').'&id='.$cu->id);
                                $data['btn_label'] = 'Post Test Ulang';
                            } else {
                                $data['description'] .= $maxRetry > 0
                                    ? ' Kesempatan Post Test ulang Anda sudah habis. Silakan mengulangi pelatihan dari tahap awal (Pre Test).'
                                    : ' Pelatihan ini tidak menyediakan Post Test ulang. Silakan mengulangi pelatihan dari tahap awal (Pre Test).';
                                $data['btn_url'] = url('mycourse/not_pass?act='.getEncryptId('restart').'&id='.$cu->id);
                                $data['btn_label'] = 'Pelatihan Ulang Dari Tahap Awal (Pre Test)';
                            }
                        } else {
                            $data['btn_url'] = url('mycourse/survey?id='.$cu->id);
                            $data['btn_label'] = 'Berikan Feedback Pelatihan';
                        }
                        break;

                    case 'Quiz': 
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
                // Read-only page (also opened by admins): the scores are stored when the
                // answers are saved or the exam is submitted, not here.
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
                    $this->authorizeCourseUser($cu);
                    $item = CourseUserQuestion::uuid($request->cuq_id);
                    if ((string) $item->course_user_id !== (string) $cu->id) {
                        abort(404);
                    }
                    // The exam type comes from the stored question, not from the form,
                    // and answers are only accepted while that exam is in progress.
                    $category = $item->category ?: Quiz::whereKey($item->quiz_id)->value('category');
                    if ($cu->status !== (self::EXAM_STATUS[$category]['ongoing'] ?? null)) {
                        DB::rollBack();
                        return back()->with('failed', 'Ujian ini sudah selesai atau belum dimulai.');
                    }
                    // The answer must be one of this question's options.
                    $options = array_map('strval', array_column(json_decode((string) $item->answers, true) ?: [], 'order'));
                    if (!is_scalar($request->option) || !in_array((string) $request->option, $options, true)) {
                        DB::rollBack();
                        return back()->withErrors(['option' => 'Pilihan jawaban tidak valid!'])->withInput();
                    }

                    // The time left is the server's; the browser can only make it shorter.
                    if ($this->syncExamTime($cu, $category, null, $request->quiz_time) < -self::EXAM_GRACE_SECONDS) {
                        $this->finishExam($cu, Quiz::findOrFail($item->quiz_id));
                        DB::commit();
                        return redirect('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$item->quiz_id)->with('failed', self::TIME_UP_MESSAGE);
                    }

                    $total_question = CourseUserQuestion::where('course_user_id', $item->course_user_id)->where('quiz_id', $item->quiz_id)->whereNull('deleted_at')->count();
                    $quality = 100 / $total_question;

                    $item->user_answer = $request->option;
                    $item->user_answer_at = date('Y-m-d H:i:s');
                    $item->poin = ($request->option == $item->correct_answer) ? $quality : 0;
                    $item->updated_by = session('id');
                    $item->save();

                    $total_poin = CourseUserQuestion::where('course_user_id', $item->course_user_id)->where('quiz_id', $item->quiz_id)->whereNull('deleted_at')->sum('poin');
                    $path = 'pre';
                    switch ($category) {
                        case 'Pre Test': 
                            $cu->score_pre = $total_poin;
                            $path = 'pre';
                            break;

                        case 'Post Test': 
                            $cu->score_post = $total_poin;
                            $path = 'post';
                            break;

                        case 'Quiz': 
                            $cu->score_quiz = $total_poin;
                            $path = 'quiz';
                            break;
                    }
                    $cu->save();

                    if ($item->order == $total_question) {
                        $quiz = Quiz::uuid($item->quiz_id);
                        $exam_result = PostTestPolicy::passed($total_poin, $quiz->score_min) ? 'Lulus' : 'Tidak Lulus';
                        switch ($category) {
                            case 'Pre Test': $cu->update(['status' => 'Selesai Pre Test', 'exam_result_pre' => $exam_result]); break;
                            case 'Post Test':
                                $temp['status'] = 'Selesai Post Test';
                                $temp['exam_result_post'] = $exam_result;
                                if ($exam_result === 'Tidak Lulus') {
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
                } catch (HttpExceptionInterface $e) {
                    DB::rollBack();
                    throw $e;
                } catch (\Exception $e) {
                    DB::rollBack();
                    return back()->with('failed', 'Error proccess.')->withInput();
                }
                break;

            case 'remaining_time_update':
                try {
                    $data = CourseUser::uuid($request->id);
                    $this->authorizeCourseUser($data);
                    $category = is_string($request->category) ? $request->category : null;
                    // Only for the exam in progress; the browser value can shorten the time, never extend it.
                    if (!isset(self::EXAM_TIME[$category]) || $data->status !== self::EXAM_STATUS[$category]['ongoing']) {
                        return response()->json(['status' => 'ERROR', 'message' => 'Ujian ini sudah selesai atau belum dimulai.']);
                    }
                    $remaining = max(0, $this->syncExamTime($data, $category, null, $request->time));
                    $data->save();

                    return response()->json([
                        'status' => 'OK',
                        'message' => 'Successfully.',
                        'remaining' => $remaining,
                    ]);
                } catch (HttpExceptionInterface $e) {
                    throw $e;
                } catch (\Exception $e) {
                    return response()->json(['status' => 'ERROR', 'message' => $e->getMessage()]);
                }
                break;

            case 'auto_submit':
                try {
                    $cu = CourseUser::uuid($request->id);
                    $this->authorizeCourseUser($cu);
                    $quiz = Quiz::uuid($request->quiz_id);
                    if ((string) $quiz->course_id !== (string) $cu->course_id || !isset(self::EXAM_STATUS[$quiz->category])) {
                        abort(404);
                    }

                    $total_poin = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->sum('poin');
                    $redirect = url('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id);
                    if ($cu->status === self::EXAM_STATUS[$quiz->category]['finished']) {
                        // Already submitted (last answer saved, or another tab): nothing to change.
                        return response()->json(['status' => true, 'message' => 'Successfully.', 'score' => number_format($total_poin, 0), 'link' => $redirect]);
                    }
                    if ($cu->status !== self::EXAM_STATUS[$quiz->category]['ongoing']) {
                        return response()->json(['status' => 'ERROR', 'message' => 'Ujian ini belum dimulai.']);
                    }
                    $this->syncExamTime($cu, $quiz->category, $quiz->duration, $request->time);
                    $this->finishExam($cu, $quiz);

                    return response()->json([
                        'status' => true,
                        'message' => 'Successfully.',
                        'score' => number_format($total_poin, 0),
                        'link' => $redirect
                    ]);
                } catch (HttpExceptionInterface $e) {
                    throw $e;
                } catch (\Exception $e) {
                    return response()->json(['status' => 'ERROR', 'message' => $e->getMessage()]);
                }
                break;

            case 'survey':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                $this->authorizeCourseUser($cu);
                if (!$this->mayGiveFeedback($cu)) {
                    if (PostTestPolicy::failed($cu)) {
                        return $this->postTestResult($cu);
                    }
                    return back()->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                $exist = CourseUserSurvey::where('course_user_id', $cu->id)->exists();
                if (!$exist) {
                    $surveys = Survey::whereNull('deleted_at')->where('course_id', $cu->course_id)->orderBy('order')->get();
                    if (count($surveys) == 0) {
                        return back()->with('failed', 'Belum ada master data survey di pelatihan <b>'.e($cu->course->title).'</b>. Harap hubungi Admin!');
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
                $this->authorizeCourseUser($cu);
                // The certificate is only issued at the feedback step, i.e. after the Post Test.
                if (!$this->mayGiveFeedback($cu)) {
                    abort(403);
                }

                // Every rating must belong to this enrolment, be filled in and be 1-5.
                $surveys = CourseUserSurvey::with(['survey'])->where('course_user_id', $cu->id)->orderBy('created_at')->get()->keyBy(fn ($cus) => (string) $cus->id);
                $poins = $request->input('poin');
                if ($surveys->isEmpty() || !is_array($poins)) {
                    return redirect('mycourse/survey?id='.$cu->id)->with('failed', 'Data evaluasi tidak valid, silakan isi ulang.');
                }
                if (array_diff(array_map('strval', array_keys($poins)), $surveys->keys()->all())) {
                    abort(404);
                }
                foreach ($surveys as $id => $cus) {
                    $poin = $poins[$id] ?? null;
                    if ($poin === null || $poin === '') {
                        return back()->with('failed', 'Rating pada <b>'.e($cus->survey->label ?? '').'</b> wajib diisi!')->withInput();
                    }
                    if (!is_scalar($poin) || filter_var($poin, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) === false) {
                        return back()->with('failed', 'Rating pada <b>'.e($cus->survey->label ?? '').'</b> tidak valid!')->withInput();
                    }
                }

                $request->validate([
                    'feedback' => 'required|string',
                ], [
                    'required' => 'Wajib diisi!',
                    'string' => 'Format tidak valid!',
                ]);

                DB::beginTransaction();
                try {
                    // Locked so a double submit cannot take two certificate numbers.
                    $cu = CourseUser::whereKey($cu->id)->lockForUpdate()->firstOrFail();
                    if (!$this->mayGiveFeedback($cu)) {
                        DB::rollBack();
                        return redirect('mycourse/start?id='.$cu->id);
                    }

                    $total = 0;
                    foreach ($surveys as $id => $cus) {
                        $poin = (int) $poins[$id];
                        $cus->poin = $poin;
                        $cus->save();
                        $total += $poin;
                    }

                    $cu->rating = $total / $surveys->count();
                    $cu->feedback = getTextSanitation($request->feedback);
                    $cu->feedback_at = date('Y-m-d H:i:s');
                    $cu->feedback_secret = $request->has('feedback_secret') ? true : false;
                    $cu->certificate = true;
                    $cu->status = 'Selesai';

                    if (!$cu->certificate_number) {
                        $generator = GeneratorCertificate::where('year', date('Y'))->whereNull('deleted_at')->lockForUpdate()->first();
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
                    // Courses that must be taken again: "Wajib Diulang" from feedback_at + N months.
                    if (is_null($cu->recertify_due_at)) {
                        $cu->recertify_due_at = Recertification::dueOnIssue($cu, $cu->feedback_at);
                    }

                    $cu->save();
                    DB::commit();
                } catch (\Throwable $e) {
                    DB::rollBack();
                    throw $e;
                }
                return redirect('mycourse/finished?id='.$cu->id);
                break;

            case 'finished':
                $cu = CourseUser::with(['course'])->uuid($request->id);
                $this->authorizeCourseUser($cu, true);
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
                // A certificate exists only once the feedback form has given it a number (status Selesai).
                if ($cu->status !== 'Selesai' || blank($cu->certificate_number)) {
                    return back()->with('failed', 'Sertifikat belum terbit. Selesaikan pembelajaran dan isi feedback terlebih dahulu.');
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
                    $bg = app(CertificateAssets::class)->backgroundDataUri($course);
                } else {
                    return back()->with('failed', 'Template Sertifikat belum disetting, harap hubungi Admin!');
                }

                // Signature specimen from the private disk (legacy public file as fallback).
                $sign = app(PrivateUploadFile::class)->signatureDataUri($course->certificate_sign);

                // A background or signature file that is gone gives a clear message instead of an error page.
                if ($bg === null || $sign === null) {
                    Log::warning('Sertifikat: file template tidak ditemukan saat unduh sertifikat', [
                        'course_user_id' => $cu->id,
                        'course_id' => $course->id,
                        'background' => $bg === null ? $course->certificate_bg : 'ok',
                        'ttd' => $sign === null ? $course->certificate_sign : 'ok',
                    ]);
                    return back()->with('failed', CertificateAssets::DOWNLOAD_MESSAGE);
                }

                // Official stamp: kept outside public/ so it cannot be downloaded by URL.
                $stamp_path = resource_path('certificate/stamp-bpom.png');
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
                $key = getDecryptIdOrNull($request->key);
                if (!in_array($key, ['next_learn', 'from_learn_to_post'], true)) {
                    abort(404);
                }
                $lecture = CourseUser::with(['course_user'])->uuid($request->lecture_id);
                $this->authorizeCourseUser($lecture);
                $cu = $lecture->course_user;
                if (!$cu) {
                    abort(404);
                }
                // Only the sub-course being learned, without a quiz (a quiz has its own flow),
                // and only after all of its contents are done.
                $gate = app(LearningGate::class);
                if ($lecture->status !== 'Pembelajaran' || $lecture->has_quiz || !in_array($cu->status, ['Pembelajaran', 'Selesai Kuis'], true)) {
                    return redirect('mycourse/learn?id='.$cu->id)->with('failed', 'Anda tidak dapat mengakses halaman ini!');
                }
                if (!$gate->lectureDone($lecture)) {
                    return redirect('mycourse/learn?id='.$cu->id.'&lecture_id='.$lecture->id)->with('failed', self::LOCKED_MESSAGE);
                }
                // The next sub-course is always the first one not started yet, whatever the request says.
                $next_lecture = CourseUser::where('course_user_id', $cu->id)->where('status', 'Belum Aktif')->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->first();
                if ($key == 'next_learn' && !$next_lecture) {
                    return redirect('mycourse/learn?id='.$cu->id);
                }
                if ($key == 'from_learn_to_post' && ($next_lecture || !$gate->otherLecturesFinished($cu, $lecture))) {
                    return redirect('mycourse/learn?id='.$cu->id)->with('failed', 'Selesaikan semua materi terlebih dahulu sebelum Post Test.');
                }

                DB::beginTransaction();
                try {
                    switch ($key) {
                        case 'next_learn':
                            $lecture->status = 'Pembelajaran Selesai';
                            $lecture->save();

                            $next_lecture->status = 'Pembelajaran';
                            $next_lecture->save();

                            $cu->status = 'Pembelajaran';
                            $cu->save();

                            DB::commit();
                            return redirect('mycourse/learn?id='.$cu->id);
                            break;

                        case 'from_learn_to_post':
                            $lecture->status = 'Pembelajaran Selesai';
                            $lecture->save();

                            $cu->status = 'Post Test';
                            $cu->save();

                            DB::commit();
                            return redirect('mycourse/post?id='.$cu->id);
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
                $this->authorizeCourseUser($cu);
                // Same rules as the buttons on the Post Test result page: only after a failed
                // Post Test; a retake while the retakes allowed for this round are not used up,
                // otherwise a restart.
                $allowed = ($act == 'repost' && PostTestPolicy::mayRetake($cu))
                    || ($act == 'restart' && PostTestPolicy::mustRestart($cu));
                if (!$allowed && in_array($act, ['repost', 'restart'], true)) {
                    return redirect('mycourse/start?id='.$cu->id)->with('failed', 'Pengulangan tidak tersedia untuk tahap pelatihan Anda saat ini.');
                }
                DB::beginTransaction();
                try {
                    if ($act == 'repost') {
                        $cu->status = 'Post Test';
                        $cu->time_post = null;
                        $cu->post_deadline_at = null;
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
                        $cu->pre_deadline_at = null;
                        $cu->post_deadline_at = null;
                        $cu->quiz_deadline_at = null;
                        $cu->score_pre = null;
                        $cu->score_post = null;
                        $cu->score_quiz = null;
                        $cu->exam_result_pre = null;
                        $cu->exam_result_post = null;
                        $cu->exam_result_quiz = null;
                        $cu->not_pass = 0;
                        $cu->learning_amount = $cu->learning_amount + 1;
                        PostTestPolicy::lock($cu);
                        $cu->save();
                        CourseUser::where('course_user_id', $cu->id)->update([
                            'status' => 'Belum Aktif',
                            'time_pre' => null,
                            'time_post' => null,
                            'time_quiz' => null,
                            'pre_deadline_at' => null,
                            'post_deadline_at' => null,
                            'quiz_deadline_at' => null,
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
                $this->authorizeCourseUser($cu, true);
                $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                
                $questions = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->orderBy('order')->get();
                
                return view('modules.mycourse.preview.pre', compact('cu','questions'));
                break;

            case 'preview-materi':
                $cu = CourseUser::with(['course.contents'])->uuid($request->id);
                $this->authorizeCourseUser($cu, true);
                $lectures = [];
                if ($cu->course->type == 'One') {
                    $lecture = $cu;
                } else {
                    if ($request->has('lecture_id')) {
                        $lecture = CourseUser::with(['course.contents'])->uuid($request->lecture_id);
                        $this->abortUnlessPartOf($lecture, $cu);
                    } else {
                        $lecture = CourseUser::with(['course.contents'])->where('course_user_id', $cu->id)->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->firstOrFail();
                    }
                }

                $contents = CourseUserContent::where('course_user_id', $lecture->id)->orderBy('order')->orderBy('created_at')->get();
                $item = null;
                if ($request->has('cuc_id')) {
                    $item = CourseUserContent::uuid($request->cuc_id);
                    if ((string) $item->course_user_id !== (string) $lecture->id) {
                        abort(404);
                    }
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
                $this->authorizeCourseUser($cu, true);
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

    /**
     * Learning pages and exam actions only work on the participant's own
     * course_users rows; admins may additionally open the read-only pages.
     * Sub-course rows without user_id fall back to the owner of their parent.
     */
    private function authorizeCourseUser(CourseUser $cu, bool $adminMayView = false): void
    {
        $ownerId = $cu->user_id;
        if (is_null($ownerId) && $cu->course_user_id) {
            $ownerId = CourseUser::whereKey($cu->course_user_id)->value('user_id');
        }
        if (!is_null($ownerId) && (string) $ownerId === (string) session('id')) {
            return;
        }
        if ($adminMayView && isAdmin()) {
            return;
        }
        abort(403);
    }

    /**
     * Seconds left in the running exam (negative once the deadline has passed),
     * computed on the server from the exam's deadline:
     *
     * - the deadline is set when the exam is first opened: now + the quiz duration,
     *   or now + the time an exam already running before deadlines existed had left;
     * - a time sent by the browser may only bring the deadline closer, never move it later.
     *
     * Also stores the time left in time_pre/time_post/time_quiz (shown on the exam
     * page and kept in the history). The caller saves the row.
     */
    private function syncExamTime(CourseUser $cu, string $category, $duration = null, $clientTime = null): int
    {
        $columns = self::EXAM_TIME[$category];
        $deadline = $cu->{$columns['deadline']};
        if (is_null($deadline)) {
            $seconds = $cu->{$columns['time']};
            if (is_null($seconds)) {
                $seconds = $duration ?? Quiz::where('course_id', $cu->course_id)->where('category', $category)->whereNull('deleted_at')->value('duration');
            }
            $deadline = now()->addSeconds(max(0, (int) $seconds));
        }

        $left = $deadline->getTimestamp() - now()->getTimestamp();
        $client = is_scalar($clientTime) ? filter_var($clientTime, FILTER_VALIDATE_INT) : false;
        if ($client !== false && $client >= 0 && $client < $left) {
            $left = $client;
            $deadline = now()->addSeconds($client);
        }

        $cu->{$columns['deadline']} = $deadline;
        $cu->{$columns['time']} = max(0, $left);

        return $left;
    }

    /**
     * Ends the running exam with the answers saved so far (time up, or the
     * browser's auto submit): score, Lulus/Tidak Lulus and the "Selesai ..." status.
     */
    private function finishExam(CourseUser $cu, Quiz $quiz): void
    {
        $total_poin = CourseUserQuestion::where('course_user_id', $cu->id)->where('quiz_id', $quiz->id)->whereNull('deleted_at')->sum('poin');
        $exam_result = PostTestPolicy::passed($total_poin, $quiz->score_min) ? 'Lulus' : 'Tidak Lulus';
        switch ($quiz->category) {
            case 'Pre Test':
                $cu->score_pre = $total_poin;
                $cu->exam_result_pre = $exam_result;
                $cu->status = 'Selesai Pre Test';
                $cu->save();
                break;

            case 'Post Test':
                $cu->score_post = $total_poin;
                $cu->exam_result_post = $exam_result;
                if ($exam_result === 'Tidak Lulus') {
                    $cu->not_pass = $cu->not_pass + 1;
                }
                $cu->status = 'Selesai Post Test';
                $cu->save();
                break;

            case 'Quiz':
                $cu->score_quiz = $total_poin;
                $cu->exam_result_quiz = $exam_result;
                $cu->status = 'Selesai Kuis';
                $cu->save();
                CourseUser::where('id', $cu->course_user_id)->update(['status' => 'Selesai Kuis']);
                break;

            default:
                abort(404);
        }
    }

    /**
     * The feedback form (and with it the certificate) is only open after the Post
     * Test: status "Selesai Post Test" or "Feedback" of the main enrolment. A failed
     * Post Test (any course type) leads to a retake or restart, never to feedback
     * (same rule as the buttons on the Post Test result page).
     */
    private function mayGiveFeedback(CourseUser $cu): bool
    {
        if (!is_null($cu->course_user_id) || !in_array($cu->status, ['Selesai Post Test', 'Feedback'], true)) {
            return false;
        }
        return $cu->exam_result_post !== 'Tidak Lulus';
    }

    /** Result page of the Post Test, where the retake/restart buttons are. */
    private function postTestResult(CourseUser $cu)
    {
        $quiz = Quiz::where('course_id', $cu->course_id)->where('category', 'Post Test')->whereNull('deleted_at')->first();
        if (!$quiz) {
            return back()->with('failed', 'Kuis Post Test belum disetting, harap hubungi Admin!');
        }

        return redirect('mycourse/exam_result?id='.$cu->id.'&quiz_id='.$quiz->id);
    }

        private function abortUnlessPartOf(CourseUser $lecture, CourseUser $cu): void
    {
        if ((string) $lecture->course_user_id !== (string) $cu->id) {
            abort(404);
        }
    }

    private function learnUrl(CourseUser $cu, CourseUser $lecture, ?CourseUserContent $item = null): string
    {
        $url = 'mycourse/learn?id='.$cu->id;
        if ((string) $lecture->id !== (string) $cu->id) {
            $url .= '&lecture_id='.$lecture->id;
        }
        if ($item) {
            $url .= '&cuc_id='.$item->id;
        }

        return url($url);
    }

    /**
     * Buttons of the learning page: "Materi Sebelumnya" and the next step
     * (next content, Kuis, next sub-course or Post Test). The next step is only
     * enabled once the current content (or, for the last step, every content) is done.
     */
    private function learnNavigation(CourseUser $cu, CourseUser $lecture, $contents, ?CourseUserContent $item): array
    {
        $gate = app(LearningGate::class);
        $index = $item ? $contents->search(fn ($content) => (string) $content->id === (string) $item->id) : false;
        $nextContent = $index === false ? null : $contents->get($index + 1);
        $prevContent = ($index === false || $index === 0) ? null : $contents->get($index - 1);
        $many = (string) $lecture->id !== (string) $cu->id;

        $prev = null;
        if ($prevContent) {
            $prev = ['url' => $this->learnUrl($cu, $lecture, $prevContent), 'label' => 'Materi Sebelumnya'];
        } elseif ($many) {
            $prevLecture = CourseUser::where('course_user_id', $cu->id)->whereNull('deleted_at')
                ->whereIn('status', LearningGate::FINISHED_LECTURE)
                ->where('course_order', '<', $lecture->course_order)
                ->orderBy('course_order', 'desc')->orderBy('created_at', 'desc')->first();
            if ($prevLecture) {
                $prev = ['url' => $this->learnUrl($cu, $prevLecture), 'label' => 'Pembelajaran Sebelumnya'];
            }
        }

        $next = ['url' => null, 'label' => null, 'color' => 'primary', 'method' => 'get', 'fields' => [], 'enabled' => false, 'final' => true];
        if ($nextContent) {
            $next = array_merge($next, [
                'url' => $this->learnUrl($cu, $lecture, $nextContent),
                'label' => 'Materi Selanjutnya',
                'color' => 'success',
                'enabled' => (bool) $item->is_done,
                'final' => false,
            ]);
        } elseif (!$many) {
            $next = array_merge($next, ['url' => url('mycourse/post?id='.$cu->id), 'label' => 'Selesai']);
        } elseif (in_array($lecture->status, LearningGate::FINISHED_LECTURE, true)) {
            // Reviewing a finished sub-course.
            $next = array_merge($next, ['url' => url('mycourse/learn?id='.$cu->id), 'label' => 'Lanjut ke Materi Saat Ini']);
        } elseif ($lecture->has_quiz) {
            $next = array_merge($next, ['url' => url('mycourse/quiz?id='.$lecture->id), 'label' => 'Kuis', 'color' => 'warning']);
        } else {
            $next_lecture = CourseUser::where('course_user_id', $cu->id)->where('status', 'Belum Aktif')->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at')->first();
            $next = array_merge($next, [
                'url' => url('mycourse/process'),
                'method' => 'post',
                'label' => $next_lecture ? 'Pembelajaran Selanjutnya' : 'Lanjut Post Test',
                'fields' => array_filter([
                    'key' => getEncryptId($next_lecture ? 'next_learn' : 'from_learn_to_post'),
                    'lecture_id' => $lecture->id,
                    'next_lecture_id' => $next_lecture ? $next_lecture->id : null,
                ]),
            ]);
        }
        if ($next['final']) {
            $next['enabled'] = in_array($lecture->status, LearningGate::FINISHED_LECTURE, true) || $gate->allDone($contents);
        }

        return ['prev' => $prev, 'next' => $next];
    }

    // The question shown on an exam page: ?order=N, otherwise the first one.
    private function currentQuestion($questions, Request $request)
    {
        if ($request->has('order')) {
            $order = filter_var($request->order, FILTER_VALIDATE_INT);
            $question = ($order === false) ? null : $questions->firstWhere('order', $order);
        } else {
            $question = $questions->first();
        }
        if (!$question) {
            abort(404);
        }
        return $question;
    }
}
