<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Emadadly\LaravelUuid\Uuids;

class LogActivity extends Model
{
    use HasFactory, Uuids;

    protected $table = 'log_activities';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
