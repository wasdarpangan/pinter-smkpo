<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumn1ToTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('course_user_questions', function (Blueprint $table) {
            $table->uuid('updated_by')->nullable();
            $table->integer('user_answer')->nullable();
            $table->timestamp('user_answer_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('course_user_questions', function (Blueprint $table) {
            //
        });
    }
}
