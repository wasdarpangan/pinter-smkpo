<?php

namespace App\Console\Commands;

use App\Models\QuarantinedFile;
use App\Services\Storage\FileQuarantine;
use App\Services\Storage\FileReferences;
use App\Services\Upload\UploadPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Files in storage/app (private disk "local") and storage/app/public (disk
 * "public") whose relative path no table refers to (FileReferences), deleted
 * data included.
 *
 * Without --force only a report per folder is printed (number of files, size,
 * example paths). --force moves the files to quarantine (storage/app/trash,
 * recorded in quarantined_files); files:purge-deleted deletes them for good after
 * FILE_PURGE_AFTER_DAYS, so a file moved by mistake can be put back until then.
 *
 * Never touched: system folders (EXCLUDED_DIRECTORIES), hidden files such as
 * .gitignore, and files changed in the last MIN_AGE_HOURS hours (an upload whose
 * data is still being saved).
 */
class StorageOrphans extends Command
{
    protected $signature = 'storage:orphans {--force : Pindahkan file yatim ke karantina (tanpa opsi ini hanya laporan)}';

    protected $description = 'Laporan file di storage yang tidak dirujuk tabel mana pun, dan pindahkan ke karantina dengan --force';

    /** Top-level folders of storage/app that never hold uploads. */
    public const EXCLUDED_DIRECTORIES = ['public', FileQuarantine::DIRECTORY, 'framework', 'logs', 'fonts', 'debugbar', 'livewire-tmp', 'laravel-excel', 'backups'];

    public const MIN_AGE_HOURS = 24;

    private const SAMPLES = 3;

    public function handle(FileReferences $references, FileQuarantine $quarantine): int
    {
        $force = (bool) $this->option('force');
        $referenced = $this->normalizedReferences($references->allReferencedPaths());
        $minTime = now()->subHours(self::MIN_AGE_HOURS)->getTimestamp();

        $orphans = [];
        foreach (['public', 'local'] as $disk) {
            foreach ($this->files($disk) as $path) {
                if (isset($referenced[$path])) {
                    continue;
                }
                if (Storage::disk($disk)->lastModified($path) > $minTime) {
                    continue;
                }
                $orphans[] = ['disk' => $disk, 'path' => $path, 'size' => (int) Storage::disk($disk)->size($path)];
            }
        }

        if ($orphans === []) {
            $this->info('Tidak ada file yatim di storage/app dan storage/app/public.');

            return self::SUCCESS;
        }

        $this->report($orphans);
        $total = array_sum(array_column($orphans, 'size'));

        if (!$force) {
            $this->info(count($orphans).' file yatim ('.UploadPolicy::formatBytes($total).') akan dipindah ke karantina. Jalankan ulang dengan --force setelah backup storage.');

            return self::SUCCESS;
        }

        $moved = 0;
        $failed = 0;
        foreach ($orphans as $orphan) {
            try {
                if ($quarantine->move($orphan['disk'], $orphan['path'], QuarantinedFile::REASON_ORPHAN) !== null) {
                    $moved++;
                }
            } catch (\Throwable $e) {
                report($e);
                $this->error('Gagal memindahkan: '.$orphan['disk'].':'.$orphan['path']);
                $failed++;
            }
        }

        $this->info("Dipindah ke karantina: {$moved}, gagal: {$failed}. File karantina dihapus permanen oleh files:purge-deleted setelah ".config('retention.file_purge_after_days', 30).' hari.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Uploaded files of a disk, without system folders and hidden files. */
    private function files(string $disk): array
    {
        $storage = Storage::disk($disk);
        $paths = [];
        foreach ($storage->files('') as $path) {
            $paths[] = $path;
        }
        foreach ($storage->directories('') as $directory) {
            if ($disk === 'local' && in_array($directory, self::EXCLUDED_DIRECTORIES, true)) {
                continue;
            }
            foreach ($storage->allFiles($directory) as $path) {
                $paths[] = $path;
            }
        }

        $paths = array_filter($paths, function ($path) {
            foreach (explode('/', $path) as $segment) {
                if (Str::startsWith($segment, '.')) {
                    return false;
                }
            }

            return FileReferences::isSafePath($path);
        });
        sort($paths);

        return array_values($paths);
    }

    /**
     * Referenced paths, also without a "storage/" or "public/" prefix that older
     * data may hold, so such files are never reported as orphans.
     */
    private function normalizedReferences(array $paths): array
    {
        foreach (array_keys($paths) as $path) {
            foreach (['storage/', 'public/', '/storage/'] as $prefix) {
                if (Str::startsWith($path, $prefix)) {
                    $paths[substr($path, strlen($prefix))] = true;
                }
            }
        }

        return $paths;
    }

    private function report(array $orphans): void
    {
        $folders = [];
        foreach ($orphans as $orphan) {
            $directory = dirname($orphan['path']);
            $key = $orphan['disk'].':'.($directory === '.' ? '/' : $directory);
            $folders[$key] = $folders[$key] ?? ['count' => 0, 'size' => 0, 'samples' => []];
            $folders[$key]['count']++;
            $folders[$key]['size'] += $orphan['size'];
            if (count($folders[$key]['samples']) < self::SAMPLES) {
                $folders[$key]['samples'][] = $orphan['path'];
            }
        }
        ksort($folders);

        $rows = [];
        foreach ($folders as $folder => $info) {
            $rows[] = [$folder, $info['count'], UploadPolicy::formatBytes($info['size']), implode(', ', $info['samples'])];
        }
        $this->table(['Folder (disk:path)', 'Jumlah', 'Ukuran', 'Contoh'], $rows);
    }
}
