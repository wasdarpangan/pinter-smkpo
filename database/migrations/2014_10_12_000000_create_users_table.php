<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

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

        User::create([
            'email' => 'superadmin@pom.go.id',
            'password' => bcrypt('superadmin@pom.go.id'),
            'name' => 'Super Admin',
            'nik' => '1234567890987654',
            'phone_number' => '089612594997',
            'address' => 'Gedung Merah Putih Lantai 6 Jl. Percetakan Negara, No. 23 Jakarta Pusat 10560',
            'company_name' => 'Direktorat Pengawasan Peredaran Pangan Olahan',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);

        User::create([
            'email' => 'admin@pom.go.id',
            'password' => bcrypt('admin@pom.go.id'),
            'name' => 'Administrator',
            'nik' => '9934567890987654',
            'phone_number' => '089612594999',
            'address' => 'Gedung Merah Putih Lantai 6 Jl. Percetakan Negara, No. 23 Jakarta Pusat 10560',
            'company_name' => 'Direktorat Pengawasan Peredaran Pangan Olahan',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        User::create([
            'email' => 'peserta@pom.go.id',
            'password' => bcrypt('peserta@pom.go.id'),
            'name' => 'John Doe',
            'nik' => '9934567890987651',
            'phone_number' => '089612594888',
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
