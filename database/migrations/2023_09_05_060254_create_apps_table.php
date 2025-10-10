<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Apps;

class CreateAppsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('apps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 255);
            $table->string('logo', 255)->nullable();
            $table->string('host_mail', 255)->nullable();
            $table->string('user_mail', 255)->nullable();
            $table->string('password_mail', 255)->nullable();
            $table->integer('port_mail')->nullable();
            $table->string('manual_book', 255)->nullable();
            $table->timestamps();
        });

        Apps::create([
            'name' => 'PINTeR SMKPO',            
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('apps');
    }
}
