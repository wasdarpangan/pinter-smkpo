<?php

namespace App\Models\ID;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    use HasFactory;

    protected $table = 'id_districts';
    protected $guarded = [];

    public function villages()
    {
        return $this->hasMany(District::class, 'district_code', 'code');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_code', 'code');
    }
}
