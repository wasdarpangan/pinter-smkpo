<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Course;
use App\Models\CourseUser;
use App\Models\Quiz;
use App\Models\CourseUserContent;
use App\Models\CourseUserComment;
use App\Models\CourseUserLike;
use App\Services\Learning\Recertification;
use DB;

class CourseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    public function manage(Request $request, $action=null)
    {
        $this->requirePost($request, $action, ['like', 'comment', 'retake']);
        switch ($action) {
            case 'list':
                $q = getSearchText($request->q);

                $query = ""; $queryBindings = [];
                if (!is_null($q)) {
                    $query .= " and (c.title ilike ? or c.description ilike ? or r.label ilike ?)";
                    $like = getLikePattern($q);
                    $queryBindings = [$like, $like, $like];
                }

                try {
                    $items = DB::table('courses as c')->leftJoin('references as r', 'r.id', '=', 'c.category_id')
                        ->whereRaw("c.deleted_at is null and c.course_id is null and c.published_at is not null".$query, $queryBindings)
                        ->selectRaw("c.*, r.label as category")
                        ->orderBy('c.order')
                        ->paginate(12)
                        ->withQueryString();
                    // Display only: the participant's own active main enrolment per card ("Terdaftar"/
                    // "Selesai" badge and the Lanjutkan button), read once for the whole page. Deleted
                    // enrolments are left out, like on Pelatihan Saya; the newest one wins.
                    $enrolments = CourseUser::whereIn('course_id', $items->pluck('id'))->where('user_id', session('id'))
                        ->whereNull('deleted_at')->whereNull('course_user_id')
                        ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
                        ->get(['id', 'course_id', 'status', 'certificate_number'])->groupBy('course_id')->map->first();
                    return view('modules.course.'.$action, compact('items', 'q', 'enrolments'));
                } catch (\Exception $e) {
                    return redirect('course/list');
                }
                break;

            case 'view':
                $course = $this->catalog(Course::with(['category', 'contents', 'subs.contents']))->uuid($request->id);
                $data = ['lectures' => [], 'total_content' => 0];
                if ($course->type == 'One') {
                    $data['lectures'][0] = $course->toArray();
                } else {
                    $data['lectures'] = $course->toArray()['subs'];
                }
                $content_ids = [];
                foreach ($data['lectures'] as $key => $item) {
                    foreach ($item['contents'] as $key2 => $value) {
                        $data['total_content']++;
                        $content_ids[] = $value['id'];
                    }
                }
                // Latest enrolment: after "Ambil Ulang" the participant has more than one.
                $cu = Recertification::latestEnrolment($course->id, session('id'));
                $recert = $cu ? Recertification::state($cu->setRelation('course', $course)) : ['due' => false, 'can_retake' => false];
                $content_views = [];
                $quiz_finishes = [];
                if ($cu) {
                    $content_views = DB::table('course_users as cu')
                        ->join('course_user_contents as cuc', 'cuc.course_user_id', '=', 'cu.id')
                        ->where('cu.user_id', session('id'))->where(fn ($w) => $w->where('cu.id', $cu->id)->orWhere('cu.course_user_id', $cu->id))->whereIn('cuc.content_id', $content_ids)->whereNull('cu.deleted_at')->whereNull('cuc.deleted_at')->whereNotNull('cuc.is_view_at')
                        ->select('cuc.content_id')->pluck('cuc.content_id')->toArray();
                    $quiz_finishes = DB::table('course_users')->where('course_user_id', $cu->id)->where('has_quiz', true)->whereNotNull('score_quiz')->select('course_id')->pluck('course_id')->toArray();
                }

                $comment = CourseUserComment::with(['user'])->where('course_id', $course->id)->whereNull('deleted_at')->whereNull('parent_comments_id')->orderBy('created_at','desc')->get();

                // dd($course->toArray(), $content_ids, $content_views);
                return view('modules.course.'.$action, compact('course', 'data', 'cu', 'content_views', 'quiz_finishes','comment', 'recert'));
                break;

            case 'add':
                $uuid = getDecryptId($request->id);
                $course = $this->catalog(Course::query())->uuid($uuid);
                $quiz = Quiz::where('course_id', $course->id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }
                // An existing enrolment is continued (also a finished one: "Lihat hasil");
                // taking a course again goes through "retake" only.
                $cu = Recertification::latestEnrolment($course->id, session('id'));
                $cu = $this->enrol($course, $cu);
                return redirect('mycourse/start?id='.$cu->id);
                break;
            case 'retake':
                // "Ambil Ulang": a new enrolment for a course that must be taken again.
                // The previous enrolment, its certificate and number are left untouched.
                $course = $this->catalog(Course::query())->uuid(getDecryptId($request->id));
                $quiz = Quiz::where('course_id', $course->id)->where('category', 'Pre Test')->whereNull('deleted_at')->first();
                if (!$quiz) {
                    return back()->with('failed', 'Kuis Pre Test belum disetting, harap hubungi Admin!');
                }

                $cu = DB::transaction(function () use ($course) {
                    $latest = Recertification::latestEnrolment($course->id, session('id'));
                    if (!$latest) {
                        return null;
                    }
                    // Locked and checked again so a double submit creates one enrolment only.
                    $latest = CourseUser::with('course')->whereKey($latest->id)->lockForUpdate()->first();
                    if (!Recertification::state($latest)['can_retake']) {
                        return null;
                    }

                    return $this->enrol($course);
                });
                if (!$cu) {
                    return back()->with('failed', 'Pelatihan ini belum perlu diambil ulang.');
                }
                return redirect('mycourse/start?id='.$cu->id);
                break;

            case 'like':
                $type = $request->type;
                $course = $this->catalog(Course::query())->uuid($request->id);
                $like = CourseUserLike::where('course_id', $course->id)->where('user_id', session('id'))->first();
                if(empty($like)){
                    CourseUserLike::create([
                        'course_id' => $course->id,
                        'user_id' => session('id'),
                        'like'=> $type == 'like' ? 1 : 0,
                        'unlike'=> $type == 'unlike' ? 1 : 0,
                    ]);
                }else{
                    $like->like = $type == 'like' ? 1 : 0;
                    $like->unlike = $type == 'unlike' ? 1 : 0;
                    $like->save();
                }
                
                return response()->json([
                    'status' => true,
                    'message' => 'Successfully.',
                ]);

                break;
            case 'comment':
                $comment = getTextSanitation($request->comment);
                $course = $this->catalog(Course::query())->uuid($request->id);

                $co = CourseUserComment::create([
                    'course_id' => $course->id,
                    'user_id' => session('id'),
                    'comment'=> $comment
                ]);
            

                if ($co) {
                    return back()->with('success', 'Sukses membagikan komentar.');
                }

                break;
            default:
                abort(404);
                break;
        }
    }

    /**
     * Enrolment of the logged-in participant: creates the main row unless one is
     * given (a new one for "Ambil Ulang"), then, for a course with sub-courses,
     * every sub-course row that is still missing (the first one open).
     */
    private function enrol(Course $course, ?CourseUser $cu = null): CourseUser
    {
        return DB::transaction(function () use ($course, $cu) {
            if (!$cu) {
                $cu = CourseUser::create([
                    'course_id' => $course->id,
                    'course_order' => $course->order,
                    'user_id' => session('id'),
                    'has_quiz' => $course->has_quiz,
                    'status' => 'Belum Aktif'
                ]);
            }
            if ($course->type == 'Many') {
                $course_subs = $course->subs;
                foreach ($course_subs as $key => $co) {
                    $exist = CourseUser::where('course_id', $co->id)->where('user_id', session('id'))->where('course_user_id', $cu->id)->exists();
                    if (!$exist) {
                        CourseUser::create([
                            'course_id' => $co->id,
                            'course_order' => $co->order,
                            'user_id' => session('id'),
                            'course_user_id' => $cu->id,
                            'has_quiz' => $co->has_quiz,
                            'status' => ($key == 0) ? 'Pembelajaran' : 'Belum Aktif',
                        ]);
                    }
                }
            }

            return $cu;
        });
    }

    /**
     * Same courses as the catalog (course/list): published main courses that are
     * not deleted. Anything else answers 404 on view, enrol, like and comment.
     */
    private function catalog($query)
    {
        return $query->whereNull('courses.deleted_at')->whereNull('courses.course_id')->whereNotNull('courses.published_at');
    }
}
