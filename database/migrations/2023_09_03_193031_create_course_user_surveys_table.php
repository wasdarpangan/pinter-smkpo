<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseUserSurveysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_user_surveys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_user_id')->nullable();
            $table->uuid('survey_id')->nullable();
            $table->double('poin')->default(0);
            $table->text('value')->nullable();
            $table->timestamps(6);
            $table->foreign('course_user_id')->references('id')->on('course_users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('survey_id')->references('id')->on('surveys')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('course_users', function (Blueprint $table) {
            $table->decimal('rating', 8, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('course_user_surveys');
    }
}
