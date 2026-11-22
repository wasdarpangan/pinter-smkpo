<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

class Ticket extends Model
{
    use HasFactory, Uuids;

    protected $table = 'tickets';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /** Ticket statuses, in the order shown in the status form and the list filter. */
    public const STATUSES = ['OPEN', 'ON_PROCESS', 'DONE'];

    /** Statuses as select options (value => label). */
    public static function statusOptions(): array
    {
        return array_combine(self::STATUSES, self::STATUSES);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id', 'id');
    }
}
