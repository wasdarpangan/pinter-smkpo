<?php

namespace App\Console\Commands;

use App\Services\Learning\ContentFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Moves training material files uploaded before materials became private from
 * storage/app/public/course/content (reachable through /storage) to
 * storage/app/course/content. The relative path stored in the database does
 * not change. Without --force only a report is printed.
 */
class MakeContentFilesPrivate extends Command
{
    protected $signature = 'content:make-private {--force : Pindahkan file (tanpa opsi ini hanya laporan)}';

    protected $description = 'Pindahkan file materi pelatihan lama dari disk public ke disk private';

    public function handle(): int
    {
        $public = Storage::disk(ContentFile::LEGACY_DISK);
        $private = Storage::disk(ContentFile::PRIVATE_DISK);
        $files = $public->allFiles(ContentFile::DIRECTORY);

        if (!$files) {
            $this->info('Tidak ada file materi di disk public.');
            return self::SUCCESS;
        }

        $moved = 0;
        $skipped = 0;
        $failed = 0;
        foreach ($files as $path) {
            if ($private->exists($path)) {
                // Same name on both disks: keep the private copy, leave the public one for a manual check.
                $this->warn('Lewati (sudah ada di private): '.$path);
                $skipped++;
                continue;
            }
            if (!$this->option('force')) {
                $this->line('Akan dipindah: '.$path);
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

        if (!$this->option('force')) {
            $this->info(count($files) - $skipped.' file akan dipindah. Jalankan ulang dengan --force setelah backup storage.');
            return self::SUCCESS;
        }

        $this->info("Dipindah: {$moved}, dilewati: {$skipped}, gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
