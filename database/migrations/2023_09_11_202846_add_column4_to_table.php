<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumn4ToTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('certificate_bg', 255)->nullable();
            $table->string('certificate_signer_position', 255)->nullable();
            $table->string('certificate_signer_name', 255)->nullable();
            $table->string('certificate_sign', 255)->nullable();
        });

        Schema::table('course_users', function (Blueprint $table) {
            $table->string('certificate_number', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('table', function (Blueprint $table) {
            //
        });
    }
}
