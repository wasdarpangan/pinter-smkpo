<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Emadadly\LaravelUuid\Uuids;

class CourseUserHistory extends Model
{
    use HasFactory, Uuids;

    protected $table = 'course_user_histories';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function course_user()
    {
        return $this->belongsTo(CourseUser::class, 'course_user_id', 'id');
    }
}
