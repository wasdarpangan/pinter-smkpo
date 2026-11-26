<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

class Course extends Model
{
    use HasFactory, Uuids;

    protected $table = 'courses';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';
    protected $appends = ['type_label'];
    protected $casts = [
        'recertification_months' => 'integer',
        'recertification_activated_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(Reference::class, 'category_id', 'id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'id');
    }

    public function userCreated()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function userUpdated()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function subs()
    {
        return $this->hasMany(Course::class, 'course_id', 'id')->whereNull('deleted_at')->orderBy('order')->orderBy('created_at');
    }

    public function questions()
    {
        return $this->hasMany(Question::class, 'course_id', 'id')->whereNull('deleted_at')->orderBy('created_at');
    }

    public function contents()
    {
        return $this->hasMany(Content::class, 'course_id', 'id')->whereNull('deleted_at')->orderBy('order')->orderBy('created_at');
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class, 'course_id', 'id')->whereNull('deleted_at')->orderBy('created_at');
    }

    public function getTypeLabelAttribute()
    {
        return getTypeLabelCourse($this->type);
    }

    public function courseUser()
    {
        return $this->hasMany(CourseUser::class, 'course_id', 'id')->whereNull('deleted_at')->whereNotNull('rating')->orderBy('feedback_at','desc');
    }

    public function courseLike()
    {
        return $this->hasMany(CourseUserLike::class, 'course_id', 'id')->whereNull('deleted_at')->where('like',1);
    }

    public function courseUnLike()
    {
        return $this->hasMany(CourseUserLike::class, 'course_id', 'id')->whereNull('deleted_at')->where('unlike',1);
    }
}
