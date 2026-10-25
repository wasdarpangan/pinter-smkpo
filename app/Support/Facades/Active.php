<?php

namespace App\Support\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed check(string|array $url, bool $deep = false, mixed $active = null, mixed $inactive = null)
 * @method static bool checkBoolean(string|array $url, bool $deep = false)
 *
 * @see \App\Support\ActiveState
 */
class Active extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \App\Support\ActiveState::class;
    }
}
