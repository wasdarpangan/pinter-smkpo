<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;
use App\Models\CourseUserQuestion;

class CourseUser extends Model
{
    use HasFactory, Uuids;

    protected $table = 'course_users';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    // Server-side end of the running exam (see MyCourseController::syncExamTime()).
    protected $casts = [
        'pre_deadline_at' => 'datetime',
        'post_deadline_at' => 'datetime',
        'quiz_deadline_at' => 'datetime',
    ];

    // const STATUS_LEARN = ['Belum Aktif', 'Sedang Berlangsung', 'Kuis'];
    // const STATUS_EXAM = [''];
    // const STATUS_1 = ['Belum Aktif', 'Pre Test', 'Selesai Pre Test', 'Pembelajaran', 'Post Test', 'Selesai Post Test', 'Feedback', 'Selesai'];
    // const STATUS_2 = ['Belum Aktif', 'Pre Test', 'Selesai Pre Test', 'Pembelajaran', 'Selesai Pembelajaran', 'Kuis', 'Selesai Kuis', 'Post Test', 'Selesai Post Test', 'Feedback', 'Selesai'];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function course_user()
    {
        return $this->belongsTo(CourseUser::class, 'course_user_id', 'id');
    }

    public function subs()
    {
        return $this->hasMany(CourseUser::class, 'course_user_id', 'id')->whereNull('deleted_at')->orderBy('course_order')->orderBy('created_at');
    }

    public function surveys()
    {
        return $this->hasMany(CourseUserSurvey::class, 'course_user_id', 'id')->orderBy('created_at');
    }
}
