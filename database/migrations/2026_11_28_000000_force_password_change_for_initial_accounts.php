<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The accounts created by 2014_10_12_000000_create_users_table must change their
 * password at the next login, like accounts created or reset by an admin
 * (users.must_change_password, enforced by AuthSession/PasswordExpiry).
 *
 * The column did not exist yet when those accounts were created, hence this
 * separate migration. On an installation that is already running, these
 * accounts are asked once more for a new password. Other accounts are untouched.
 */
return new class extends Migration
{
    public const INITIAL_ACCOUNT_EMAILS = ['superadmin@pom.go.id', 'admin@pom.go.id', 'peserta@pom.go.id'];

    public function up()
    {
        DB::table('users')
            ->whereIn('email', self::INITIAL_ACCOUNT_EMAILS)
            ->update(['must_change_password' => true]);
    }

    public function down()
    {
        // Nothing to undo: the previous value per account is unknown, and
        // clearing the flag would let an initial password stay in use.
    }
};
