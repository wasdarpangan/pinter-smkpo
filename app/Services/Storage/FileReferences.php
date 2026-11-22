<?php

namespace App\Services\Storage;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every database column that holds the relative path of an uploaded file
 * (the same relative path is used on the "public" and the private "local" disk).
 *
 * Used before a file is moved or deleted for good, so a file that active data
 * still uses is never touched, and by `storage:orphans` to find files that no
 * row refers to. A new upload column must be added to COLUMNS.
 */
class FileReferences
{
    /**
     * table => [column => prefix]. The prefix is put in front of the stored
     * value to get the relative path (users.profile_photo_path only holds the
     * file name of a file in "profile/").
     */
    public const COLUMNS = [
        'contents' => ['file' => ''],
        'course_user_contents' => ['file' => ''],
        'questions' => ['file' => ''],
        'courses' => ['image' => '', 'certificate_bg' => '', 'certificate_sign' => '', 'file_certificate' => ''],
        'sharing_document' => ['file' => ''],
        'tickets' => ['file_support' => ''],
        'users' => ['file_letter_assignment' => '', 'profile_photo_path' => 'profile/'],
        'apps' => ['logo' => '', 'manual_book' => ''],
    ];

    /** @var array<string, bool> */
    private $columnExists = [];

    /** True for a relative path without traversal, absolute parts or empty segments. */
    public static function isSafePath(?string $path): bool
    {
        return is_string($path)
            && $path !== ''
            && strlen($path) <= 500
            && !Str::startsWith($path, ['/', '.'])
            && !Str::contains($path, ['..', '\\', "\0", '//']);
    }

    /**
     * True when a row that is not deleted (deleted_at is null, or the table has
     * no deleted_at) refers to the path in any of the columns.
     */
    public function isInUse(string $path): bool
    {
        return $this->isReferenced($path, true);
    }

    /** True when any row, deleted or not, refers to the path. */
    public function isReferenced(string $path, bool $activeOnly = false): bool
    {
        foreach ($this->columns() as [$table, $column, $prefix]) {
            if ($prefix !== '') {
                if (!Str::startsWith($path, $prefix)) {
                    continue;
                }
                $value = substr($path, strlen($prefix));
            } else {
                $value = $path;
            }

            $query = DB::table($table)->where($column, $value);
            if ($activeOnly && $this->hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every relative path referred to by any row, deleted or not, as a set
     * (path => true). Used to scan a whole folder without one query per file.
     *
     * @return array<string, bool>
     */
    public function allReferencedPaths(): array
    {
        $paths = [];
        foreach ($this->columns() as [$table, $column, $prefix]) {
            DB::table($table)->whereNotNull($column)->where($column, '!=', '')
                ->select($column)->distinct()->orderBy($column)
                ->chunk(1000, function ($rows) use (&$paths, $column, $prefix) {
                    foreach ($rows as $row) {
                        $paths[$prefix.$row->{$column}] = true;
                    }
                });
        }

        return $paths;
    }

    /**
     * Existing columns as [table, column, prefix]; columns missing in an older
     * schema are skipped.
     *
     * @return array<int, array{0:string,1:string,2:string}>
     */
    public function columns(): array
    {
        $columns = [];
        foreach (self::COLUMNS as $table => $list) {
            foreach ($list as $column => $prefix) {
                if ($this->hasColumn($table, $column)) {
                    $columns[] = [$table, $column, $prefix];
                }
            }
        }

        return $columns;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table.'.'.$column;
        if (!array_key_exists($key, $this->columnExists)) {
            $this->columnExists[$key] = Schema::hasTable($table) && Schema::hasColumn($table, $column);
        }

        return $this->columnExists[$key];
    }
}
