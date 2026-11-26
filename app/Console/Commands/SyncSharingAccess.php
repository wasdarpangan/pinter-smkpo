<?php

namespace App\Console\Commands;

use App\Models\Sharing;
use App\Services\Sharing\SharingFileStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Puts every active Informasi SMKPO file on the disk of its access: Private
 * (the entry or a folder above it is Private) on the private disk
 * storage/app/sharing, Public on the public disk storage/app/public/sharing.
 * Needed once after deploy (files of Private folders uploaded earlier are on
 * the public disk), and to retry a move that failed when a category was
 * changed. The paths in the database do not change. Without --force only a
 * report is printed. Safe to run again: files already on the right disk are
 * not touched; a file on both disks with a different size is reported and
 * left as it is.
 */
class SyncSharingAccess extends Command
{
    protected $signature = 'sharing:sync-access {--force : Pindahkan file (tanpa opsi ini hanya laporan)}';

    protected $description = 'Pindahkan file Informasi SMKPO ke disk sesuai akses Public/Private';

    public function handle(SharingFileStorage $storage): int
    {
        $force = (bool) $this->option('force');
        $storage->refresh();

        $toPrivate = 0;
        $toPublic = 0;
        $moved = 0;
        $failed = 0;
        $missing = 0;

        $rows = Sharing::query()->whereNull('deleted_at')->whereNotNull('file')->orderBy('id')->get(['id', 'file', 'parent_id', 'category']);
        foreach ($rows as $row) {
            $path = (string) $row->file;
            if ($path === '') {
                continue;
            }
            if (!SharingFileStorage::isSafePath($path)) {
                $this->warn('Lewati (path tidak valid): '.$row->id);
                continue;
            }
            $private = $storage->isPrivate((string) $row->id);
            $wrong = Storage::disk(SharingFileStorage::diskName(!$private));
            $right = Storage::disk(SharingFileStorage::diskName($private));
            if (!$wrong->exists($path)) {
                if (!$right->exists($path)) {
                    $missing++;
                }
                continue;
            }

            $private ? $toPrivate++ : $toPublic++;
            $label = $private ? 'ke private' : 'ke public';
            if (!$force) {
                $this->line('Akan dipindah ('.$label.'): '.$path);
                continue;
            }

            $status = $storage->moveTo($path, $private);
            if ($status === 'moved' || $status === 'already') {
                $moved++;
            } else {
                $this->error('Gagal memindahkan ('.$status.'): '.$path);
                $failed++;
            }
        }

        $total = $toPrivate + $toPublic;
        if ($total === 0) {
            $this->info('Semua file Informasi SMKPO sudah berada di disk sesuai aksesnya.'.($missing ? ' File tidak ditemukan: '.$missing.'.' : ''));

            return self::SUCCESS;
        }

        if (!$force) {
            $this->info("{$total} file akan dipindah ({$toPrivate} ke private, {$toPublic} ke public). Jalankan ulang dengan --force setelah backup storage.");

            return self::SUCCESS;
        }

        $this->info("Dipindah: {$moved}, gagal: {$failed}.".($missing ? " File tidak ditemukan: {$missing}." : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
