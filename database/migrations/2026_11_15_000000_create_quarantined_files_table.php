<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files moved to the quarantine folder (storage/app/trash, private disk "local"):
 *
 * - reason "deleted": a public file whose data was deleted, moved right away so
 *   its old /storage URL no longer works (App\Services\Storage\FileQuarantine);
 * - reason "orphan": a file no table refers to, moved by `storage:orphans --force`.
 *
 * The original location is kept so the file can be found again (e.g. the
 * background of a certificate that was already issued) and deleted for good by
 * `files:purge-deleted` after FILE_PURGE_AFTER_DAYS (purged_at is then set).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('quarantined_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('disk', 20);
            $table->string('path', 500);
            $table->string('quarantine_path', 600);
            $table->string('reason', 20);
            $table->string('source_table', 64)->nullable();
            $table->uuid('source_id')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamp('quarantined_at');
            $table->timestamp('purged_at')->nullable();
            $table->timestamps(6);

            $table->index(['disk', 'path']);
            $table->index(['reason', 'purged_at', 'quarantined_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('quarantined_files');
    }
};
