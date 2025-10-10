<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseUserContentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_user_contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_user_id')->nullable();
            $table->uuid('content_id')->nullable();
            $table->string('title', 500)->nullable();
            $table->text('description')->nullable();
            $table->integer('order')->nullable();
            $table->string('type', 50)->nullable();
            $table->text('file')->nullable();
            $table->string('file_size', 50)->nullable();
            $table->string('file_type', 50)->nullable();
            $table->integer('duration_iframe')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_view')->default(false);
            $table->timestamp('is_view_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps(6);
            $table->foreign('course_user_id')->references('id')->on('course_users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('content_id')->references('id')->on('contents')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('course_user_contents');
    }
}
