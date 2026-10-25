<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddHashedOtpColumnsToUsersTable extends Migration
{
    /**
     * OTP codes are stored as an HMAC (sha256, hex) bound to the user and the
     * purpose, with their own expiry and attempt counter.
     *
     * The legacy `otp` column held plaintext codes; it is emptied here (old codes
     * stop working) and no longer written to by the application.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('otp_hash', 64)->nullable();
            $table->string('otp_purpose', 50)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->smallInteger('otp_attempts')->default(0);
        });

        DB::table('users')->whereNotNull('otp')->update(['otp' => null]);
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['otp_hash', 'otp_purpose', 'otp_expires_at', 'otp_attempts']);
        });
    }
}
