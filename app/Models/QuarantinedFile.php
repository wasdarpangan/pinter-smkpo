<?php

namespace App\Models;

use App\Models\Concerns\Uuids;
use Illuminate\Database\Eloquent\Model;

/** A file moved to the quarantine folder, see App\Services\Storage\FileQuarantine. */
class QuarantinedFile extends Model
{
    use Uuids;

    public const REASON_DELETED = 'deleted';
    public const REASON_ORPHAN = 'orphan';

    protected $table = 'quarantined_files';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = [
        'quarantined_at' => 'datetime',
        'purged_at' => 'datetime',
        'size' => 'integer',
    ];
}
