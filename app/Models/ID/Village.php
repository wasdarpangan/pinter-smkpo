<?php

namespace App\Models\ID;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Village extends Model
{
    use HasFactory;

    protected $table = 'id_villages';
    protected $guarded = [];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_code', 'code');
    }
}
