<?php

namespace App\Models\ID;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    use HasFactory;

    protected $table = 'id_provinces';
    protected $guarded = [];

    public function cities()
    {
        return $this->hasMany(City::class, 'province_code', 'code');
    }
}
