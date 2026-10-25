<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSessionVersionToUsersTable extends Migration
{
    /**
     * This application logs users in through its own session keys
     * (see App\Http\Middleware\AuthSession), so Laravel's logoutOtherDevices()
     * cannot end sessions that were opened before a password reset. A version
     * counter on the user gives every session a value to compare against: a
     * successful reset bumps it and all older sessions stop matching.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('session_version')->default(1);
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('session_version');
        });
    }
}
