<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

/**
 * How often a question has been given to a participant (one row per
 * course_users row and question). Kept when an attempt is reset (Post Test
 * ulang, pelatihan ulang), so the next draw can prefer unseen questions.
 */
class CourseUserQuestionDraw extends Model
{
    use Uuids;

    protected $table = 'course_user_question_draws';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';
}
