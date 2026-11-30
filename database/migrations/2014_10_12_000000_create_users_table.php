<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use Illuminate\Support\Str;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('name', 255)->nullable();
            $table->string('nik', 50)->nullable();
            $table->string('phone_number', 50)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('file_letter_assignment', 255)->nullable();
            $table->string('role', 255)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('otp', 50)->nullable();
            $table->string('profile_photo_path', 255)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_number_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps(6);
        });

        // Initial accounts: password from INITIAL_ACCOUNT_PASSWORD, or random when it
        // is empty; never a value written in the code. NIK and phone numbers are
        // placeholders, not real data. A later migration flags these accounts to
        // change the password at the first login. forceCreate(): role and status are
        // guarded on the model and these rows are trusted seed data.
        $initialPassword = function () {
            $password = (string) config('auth.initial_account_password');

            return bcrypt($password !== '' ? $password : Str::random(40));
        };

        User::forceCreate([
            'email' => 'superadmin@pom.go.id',
            'password' => $initialPassword(),
            'name' => 'Super Admin',
            'nik' => '0000000000000001',
            'phone_number' => '080000000001',
            'address' => 'Gedung Merah Putih Lantai 6 Jl. Percetakan Negara, No. 23 Jakarta Pusat 10560',
            'company_name' => 'Direktorat Pengawasan Peredaran Pangan Olahan',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);

        User::forceCreate([
            'email' => 'admin@pom.go.id',
            'password' => $initialPassword(),
            'name' => 'Administrator',
            'nik' => '0000000000000002',
            'phone_number' => '080000000002',
            'address' => 'Gedung Merah Putih Lantai 6 Jl. Percetakan Negara, No. 23 Jakarta Pusat 10560',
            'company_name' => 'Direktorat Pengawasan Peredaran Pangan Olahan',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        User::forceCreate([
            'email' => 'peserta@pom.go.id',
            'password' => $initialPassword(),
            'name' => 'John Doe',
            'nik' => '0000000000000003',
            'phone_number' => '080000000003',
            'address' => 'Gedung Merah Putih Lantai 6 Jl. Percetakan Negara, No. 23 Jakarta Pusat 10560',
            'company_name' => 'PT. Lorem Ipsum',
            'role' => 'Peserta',
            'status' => 'Aktif',
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
}
