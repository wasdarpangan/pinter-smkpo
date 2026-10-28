<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLookupIndexesForNavigationAndSearch extends Migration
{
    /**
     * PostgreSQL does not index foreign key columns by itself. These columns are
     * read on every learning page (course_users of a participant, the questions
     * and contents of an attempt) and on the activity log list. Indexes that
     * already exist (e.g. added by hand on a server) are skipped.
     */
    private const INDEXES = [
        'course_users' => [['user_id'], ['course_id'], ['course_user_id']],
        'course_user_contents' => [['course_user_id']],
        'course_user_surveys' => [['course_user_id']],
        'course_user_histories' => [['course_user_id']],
        'questions' => [['course_id']],
        'quizzes' => [['course_id', 'category']],
        'log_activities' => [['created_at'], ['user_id']],
    ];

    public function up()
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            foreach ($indexes as $columns) {
                if (Schema::hasIndex($tableName, $columns)) {
                    continue;
                }
                Schema::table($tableName, function (Blueprint $table) use ($columns) {
                    $table->index($columns);
                });
            }
        }
    }

    public function down()
    {
        // Only indexes with the default name created by up() are dropped.
        foreach (self::INDEXES as $tableName => $indexes) {
            foreach ($indexes as $columns) {
                $name = $tableName.'_'.implode('_', $columns).'_index';
                if (Schema::hasIndex($tableName, $name)) {
                    Schema::table($tableName, function (Blueprint $table) use ($name) {
                        $table->dropIndex($name);
                    });
                }
            }
        }
    }
}
