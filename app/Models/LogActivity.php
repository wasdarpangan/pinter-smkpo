<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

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

    // Set while an admin used "login sebagai": the admin who performed the action.
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id', 'id');
    }
}
