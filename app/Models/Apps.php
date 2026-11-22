<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Casts\EncryptedOrNull;
use App\Models\Concerns\Uuids;

class Apps extends Model
{
    use HasFactory, Uuids;

    protected $table = 'apps';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    // Kredensial disimpan terenkripsi (APP_KEY); dibaca sudah didekripsi.
    protected $casts = [
        'password_mail' => EncryptedOrNull::class,
        'api_key_watzap' => EncryptedOrNull::class,
        'number_key_watzap' => EncryptedOrNull::class,
        'siasn_username' => EncryptedOrNull::class,
        'siasn_password' => EncryptedOrNull::class,
    ];

    /** Credential columns still holding plaintext (saved before encryption or edited directly). */
    public function plaintextCredentials(array $columns = ['password_mail', 'api_key_watzap', 'number_key_watzap']): array
    {
        return array_values(array_filter($columns, fn ($column) => EncryptedOrNull::isPlaintext($this->getRawOriginal($column))));
    }

}
