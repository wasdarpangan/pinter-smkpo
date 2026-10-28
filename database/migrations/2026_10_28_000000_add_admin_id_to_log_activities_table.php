<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdminIdToLogActivitiesTable extends Migration
{
    /**
     * While an admin uses "login sebagai", user_id is the impersonated account;
     * admin_id records the admin who actually performed the action.
     * No foreign key, like user_id: the log must outlive the accounts it names.
     */
    public function up()
    {
        Schema::table('log_activities', function (Blueprint $table) {
            $table->uuid('admin_id')->nullable();
            $table->index('admin_id');
        });
    }

    public function down()
    {
        Schema::table('log_activities', function (Blueprint $table) {
            $table->dropIndex(['admin_id']);
            $table->dropColumn('admin_id');
        });
    }
}
