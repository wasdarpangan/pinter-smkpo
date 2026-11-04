<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

class CourseUserContent extends Model
{
    use HasFactory, Uuids;

    protected $table = 'course_user_contents';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = [
        'is_done' => 'boolean',
    ];

    public function course_user()
    {
        return $this->belongsTo(CourseUser::class, 'course_user_id', 'id');
    }

    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id', 'id');
    }
}
