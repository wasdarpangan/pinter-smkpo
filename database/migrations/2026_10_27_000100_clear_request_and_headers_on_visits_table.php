<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ClearRequestAndHeadersOnVisitsTable extends Migration
{
    /**
     * shetabit/visitor menyimpan request->all() dan seluruh header (termasuk
     * Cookie) ke tabel visits, sehingga password, OTP, NIK dan session id bisa
     * tersimpan plaintext. Data baru sudah dikosongkan sejak AppServiceProvider;
     * migration ini membersihkan data lama. Kolom lain (dipakai statistik
     * kunjungan di dashboard) tidak diubah.
     *
     * Tidak dapat dibatalkan: lakukan backup database sebelum deploy.
     */
    public function up()
    {
        DB::table(config('visitor.table_name'))
            ->whereNotNull('request')
            ->orWhereNotNull('headers')
            ->update(['request' => null, 'headers' => null]);
    }

    public function down()
    {
        // Data yang sudah dikosongkan tidak dapat dikembalikan.
    }
}
