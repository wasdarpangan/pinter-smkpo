<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Roles;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 255);
            $table->string('value', 255);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps(6);
        });

        Roles::create([
            'name' => 'Super Admin',
            'value' => 'Super Admin',
            'deleted_at' => date('Y-m-d H:i:s')            
        ]);

        Roles::create([
            'name' => 'Admin',
            'value' => 'Admin'        
        ]);

        Roles::create([
            'name' => 'Peserta',
            'value' => 'Peserta'     
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('roles');
    }
}
