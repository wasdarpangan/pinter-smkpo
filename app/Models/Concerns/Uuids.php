<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Ramsey\Uuid\Uuid;

/**
 * UUID primary keys and the ::uuid() lookup, replacing emadadly/laravel-uuid
 * (no Laravel 13 support) with the same behaviour:
 *
 * - a new model gets a random UUID v4 in config('uuid.default_uuid_column');
 * - the UUID of an existing model cannot be changed on save;
 * - ::uuid($value) only accepts a well-formed UUID and throws
 *   ModelNotFoundException (404) for anything else or when nothing matches.
 *   The registration guards rely on this exception.
 */
trait Uuids
{
    protected static function bootUuids()
    {
        static::creating(function (Model $model) {
            $column = config('uuid.default_uuid_column');

            if ($column === 'id') {
                $model->incrementing = false;
            }

            if (!$model->{$column}) {
                $model->{$column} = Uuid::uuid4()->toString();
            }
        });

        static::saving(function (Model $model) {
            $column = config('uuid.default_uuid_column');
            $original = $model->getOriginal($column);

            if ($original !== $model->{$column}) {
                $model->{$column} = $original;
            }
        });
    }

    public function scopeUuid($query, $uuid, $first = true)
    {
        // is_string() first: an array (?id[]=x) is a 404, not a TypeError.
        if (!is_string($uuid) || preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $uuid) !== 1) {
            throw (new ModelNotFoundException)->setModel(get_class($this));
        }

        $results = $query->where($this->getTable().'.'.config('uuid.default_uuid_column'), $uuid);

        return $first ? $results->firstOrFail() : $results;
    }
}
