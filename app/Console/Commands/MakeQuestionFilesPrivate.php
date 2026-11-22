<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Removes exam material that older versions of the application left on the
 * public disk (storage/app/public, reachable through /storage):
 *
 * - import/: temporary copies of bank soal Excel uploads (questions with their
 *   answer keys). They were meant to be deleted right after reading and are not
 *   referenced anywhere, so --force deletes them. Imports now read the upload
 *   temp file of PHP directly and never copy it.
 * - course/question/: files of the former question form, which has no upload
 *   any more. --force moves them to the same relative path on the private disk
 *   (storage/app/course/question), so nothing is lost.
 *
 * Without --force only a report is printed (number of files, size, and for
 * course/question whether a database row still refers to the file). Safe to
 * run again: a file that already exists on the private disk is skipped and
 * reported for a manual check.
 */
class MakeQuestionFilesPrivate extends Command
{
    protected $signature = 'questions:make-private {--force : Hapus/pindahkan file (tanpa opsi ini hanya laporan)}';

    protected $description = 'Hapus sisa file import bank soal dan pindahkan file soal lama dari disk public ke disk private';

    public const PUBLIC_DISK = 'public';
    public const PRIVATE_DISK = 'local';
    public const IMPORT_DIRECTORY = 'import';
    public const QUESTION_DIRECTORY = 'course/question';

    /** Columns that may hold the relative path of an uploaded file. */
    private const REFERENCE_COLUMNS = [
        ['questions', 'file'],
        ['contents', 'file'],
        ['course_user_contents', 'file'],
    ];

    public function handle(): int
    {
        $public = Storage::disk(self::PUBLIC_DISK);
        $private = Storage::disk(self::PRIVATE_DISK);
        $force = (bool) $this->option('force');

        $imports = $this->files(self::IMPORT_DIRECTORY);
        $questions = $this->files(self::QUESTION_DIRECTORY);

        $this->line('File import bank soal di disk public ('.self::IMPORT_DIRECTORY.'/): '.count($imports).' file, '.$this->size($imports).'.');
        $this->line('File soal di disk public ('.self::QUESTION_DIRECTORY.'/): '.count($questions).' file, '.$this->size($questions).'.');

        if (!$imports && !$questions) {
            $this->info('Tidak ada file import bank soal atau file soal di disk public.');
            return self::SUCCESS;
        }

        $references = $this->references($questions);

        $deleted = 0;
        $moved = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($imports as $path) {
            if (!$force) {
                $this->line('Akan dihapus (import bank soal, '.$this->size([$path]).'): '.$path);
                continue;
            }
            if ($public->delete($path) && !$public->exists($path)) {
                $deleted++;
            } else {
                $this->error('Gagal menghapus: '.$path);
                $failed++;
            }
        }

        foreach ($questions as $path) {
            $referenced = isset($references[$path]) ? 'dirujuk di '.implode(', ', $references[$path]) : 'tidak dirujuk di database';
            if ($private->exists($path)) {
                // Same name on both disks: keep the private copy, leave the public one for a manual check.
                $this->warn('Lewati (sudah ada di private): '.$path.' ('.$referenced.')');
                $skipped++;
                continue;
            }
            if (!$force) {
                $this->line('Akan dipindah (file soal, '.$this->size([$path]).', '.$referenced.'): '.$path);
                continue;
            }

            $stream = $public->readStream($path);
            $written = $stream !== null && $private->writeStream($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($written && $private->size($path) === $public->size($path)) {
                $public->delete($path);
                $moved++;
            } else {
                $this->error('Gagal memindahkan: '.$path);
                $failed++;
            }
        }

        if (!$force) {
            $this->info(count($imports).' file import akan dihapus, '.(count($questions) - $skipped).' file soal akan dipindah, '.$skipped.' dilewati. Jalankan ulang dengan --force setelah backup storage.');
            return self::SUCCESS;
        }

        $this->info("Dihapus: {$deleted}, dipindah: {$moved}, dilewati: {$skipped}, gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Files below the folder on the public disk, sorted. */
    private function files(string $directory): array
    {
        $public = Storage::disk(self::PUBLIC_DISK);
        if (!$public->exists($directory)) {
            return [];
        }

        $paths = $public->allFiles($directory);
        sort($paths);

        return array_values($paths);
    }

    private function size(array $paths): string
    {
        $public = Storage::disk(self::PUBLIC_DISK);
        $bytes = array_sum(array_map(fn ($path) => $public->size($path), $paths));

        return number_format($bytes, 0, ',', '.').' byte';
    }

    /** Path => list of "table.column" that hold exactly that path. */
    private function references(array $paths): array
    {
        if (!$paths) {
            return [];
        }

        $found = [];
        foreach (self::REFERENCE_COLUMNS as [$table, $column]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }
            foreach (array_chunk($paths, 500) as $chunk) {
                foreach (DB::table($table)->whereIn($column, $chunk)->distinct()->pluck($column) as $path) {
                    $found[$path][] = $table.'.'.$column;
                }
            }
        }

        return $found;
    }
}
