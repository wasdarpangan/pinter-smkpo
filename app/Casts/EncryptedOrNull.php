<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Like Laravel's "encrypted" cast, with two contingencies when decryption fails:
 *
 * - the value is a Laravel encryption payload that cannot be decrypted (e.g. APP_KEY
 *   changed): read as null, so callers treat it as "not configured" instead of a 500;
 * - the value is not an encryption payload (plaintext saved before encryption, or
 *   written directly in the database): returned as is, so OTP keeps working until the
 *   migration runs or Super Admin saves the settings again. Nothing is rewritten on read.
 *
 * Only the table and column are logged, never the value.
 */
class EncryptedOrNull implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException $exception) {
            $context = ['table' => $model->getTable(), 'column' => $key];

            if (static::isEncryptedPayload($value)) {
                Log::warning('Kolom terenkripsi tidak dapat didekripsi, dianggap kosong.', $context);

                return null;
            }

            Log::warning('Kredensial masih plaintext, jalankan migration atau simpan ulang Pengaturan.', $context);

            return (string) $value;
        }
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Crypt::encryptString((string) $value);
    }

    /** Shape of a Laravel encryption payload: base64 of JSON with iv, value and mac. */
    public static function isEncryptedPayload($value): bool
    {
        $json = base64_decode((string) $value, true);
        $payload = $json === false ? null : json_decode($json, true);

        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']);
    }

    /** A stored value that is neither empty nor an encryption payload. */
    public static function isPlaintext($value): bool
    {
        return $value !== null && $value !== '' && !static::isEncryptedPayload($value);
    }
}
