<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Emadadly\LaravelUuid\Uuids;

class Content extends Model
{
    use HasFactory, Uuids;

    protected $table = 'contents';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    // Format : pdf; Max File : 25 MB - 'accept','application/pdf'
    // Format : mp4,mkv; Max File : 500 MB - 'accept','video/mp4,video/x-m4v,video/*'
    // Format : PPTX,PPT; Max File : 10 MB - 'accept','application/vnd.ms-powerpoint,.pptx'
    // Format : DOCX,DOC; Max File : 4 MB - 'accept','application/msword'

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

    public function courseUserContents()
    {
        return $this->hasMany(CourseUserContent::class, 'content_id', 'id')->orderBy('created_at');
    }
}
