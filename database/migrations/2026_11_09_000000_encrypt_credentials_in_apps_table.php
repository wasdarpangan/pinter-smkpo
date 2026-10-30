<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kredensial di tabel apps (password SMTP, API key dan number key WatZap) disimpan
 * terenkripsi dengan APP_KEY. Ciphertext lebih panjang dari 255 karakter, jadi
 * kolomnya diubah ke text. Aman dijalankan ulang: nilai yang sudah terenkripsi dilewati.
 * Jalankan dengan APP_KEY yang sama dengan aplikasi.
 */
return new class extends Migration
{
    private const COLUMNS = ['password_mail', 'api_key_watzap', 'number_key_watzap'];

    public function up()
    {
        Schema::table('apps', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->text($column)->nullable()->change();
            }
        });

        foreach (DB::table('apps')->get() as $row) {
            $changes = [];
            foreach (self::COLUMNS as $column) {
                $value = $row->{$column};
                if ($value !== null && $value !== '' && !$this->isEncrypted($value)) {
                    $changes[$column] = Crypt::encryptString($value);
                }
            }
            if ($changes) {
                DB::table('apps')->where('id', $row->id)->update($changes);
            }
        }
    }

    public function down()
    {
        foreach (DB::table('apps')->get() as $row) {
            $changes = [];
            foreach (self::COLUMNS as $column) {
                $value = $row->{$column};
                if ($value !== null && $value !== '' && $this->isEncrypted($value)) {
                    $changes[$column] = Crypt::decryptString($value);
                }
            }
            if ($changes) {
                DB::table('apps')->where('id', $row->id)->update($changes);
            }
        }

        Schema::table('apps', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->string($column, 255)->nullable()->change();
            }
        });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException $exception) {
            return false;
        }
    }
};
