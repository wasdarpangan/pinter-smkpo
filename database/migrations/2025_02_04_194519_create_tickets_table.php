<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTicketsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('user_id')->nullable();
            $table->string('code', 50)->nullable();
            $table->string('subject', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('file_support', 255)->nullable();
            $table->string('status', 50)->nullable();
            $table->text('respond')->nullable();
            $table->timestamp('respond_at')->nullable();
            $table->uuid('admin_id')->nullable();
            $table->timestamps(6);
            $table->timestamp('deleted_at')->nullable();
            $table->foreign('user_id')->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('admin_id')->references('id')->on('users')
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
        Schema::dropIfExists('tickets');
    }
}
