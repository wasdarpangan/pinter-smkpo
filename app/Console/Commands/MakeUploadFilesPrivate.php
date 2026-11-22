<?php

namespace App\Console\Commands;

use App\Services\Upload\PrivateUploadFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Moves personal uploads made before they became private (surat tugas, lampiran
 * tiket, foto profil, spesimen tanda tangan sertifikat) from storage/app/public
 * (reachable through /storage) to the same relative path under storage/app.
 * The paths stored in the database do not change. Without --force only a report
 * is printed. Safe to run again: files already moved are no longer on the
 * public disk, and a file that exists on both disks is skipped and reported.
 *
 * Certificate backgrounds share the course/certificate folder but stay public:
 * only signature files (referenced by courses.certificate_sign, or named
 * "<course id>-sign-..." by MasterDataController) are moved, and never a file
 * that is used as a background.
 */
class MakeUploadFilesPrivate extends Command
{
    protected $signature = 'uploads:make-private {--force : Pindahkan file (tanpa opsi ini hanya laporan)}';

    protected $description = 'Pindahkan file surat tugas, lampiran tiket, foto profil, dan spesimen TTD lama dari disk public ke disk private';

    private const LABELS = [
        PrivateUploadFile::LETTER => 'Surat tugas',
        PrivateUploadFile::TICKET => 'Lampiran tiket',
        PrivateUploadFile::PROFILE => 'Foto profil',
        PrivateUploadFile::SIGN => 'Spesimen TTD',
    ];

    public function handle(PrivateUploadFile $files): int
    {
        $public = Storage::disk(PrivateUploadFile::LEGACY_DISK);
        $private = Storage::disk(PrivateUploadFile::PRIVATE_DISK);
        $force = (bool) $this->option('force');

        $total = 0;
        $moved = 0;
        $skipped = 0;
        $failed = 0;
        foreach (array_keys(self::LABELS) as $kind) {
            foreach ($this->candidates($files, $kind) as $path) {
                $total++;
                if ($private->exists($path)) {
                    // Same name on both disks: keep the private copy, leave the public one for a manual check.
                    $this->warn('Lewati (sudah ada di private): '.$path);
                    $skipped++;
                    continue;
                }
                if (!$force) {
                    $this->line('Akan dipindah ('.self::LABELS[$kind].'): '.$path);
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
        }

        if ($total === 0) {
            $this->info('Tidak ada file surat tugas, lampiran tiket, foto profil, atau spesimen TTD di disk public.');
            return self::SUCCESS;
        }

        if (!$force) {
            $this->info(($total - $skipped).' file akan dipindah, '.$skipped.' dilewati. Jalankan ulang dengan --force setelah backup storage.');
            return self::SUCCESS;
        }

        $this->info("Dipindah: {$moved}, dilewati: {$skipped}, gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Files of this kind that are still on the public disk. */
    private function candidates(PrivateUploadFile $files, string $kind): array
    {
        $public = Storage::disk(PrivateUploadFile::LEGACY_DISK);
        $directory = $files->directory($kind);

        if ($kind !== PrivateUploadFile::SIGN) {
            // These folders only ever hold this kind of upload, including files no longer referenced.
            $paths = array_filter($public->allFiles($directory), fn ($path) => $files->isPathOf($kind, $path));
            sort($paths);

            return array_values($paths);
        }

        $backgrounds = DB::table('courses')->whereNotNull('certificate_bg')->pluck('certificate_bg')->all();
        $referenced = DB::table('courses')->whereNotNull('certificate_sign')->pluck('certificate_sign')->all();
        $named = array_filter($public->allFiles($directory), fn ($path) => str_contains(basename($path), '-sign-'));

        $paths = [];
        foreach (array_merge($referenced, $named) as $path) {
            if ($files->isPathOf($kind, $path) && !in_array($path, $backgrounds, true) && $public->exists($path)) {
                $paths[$path] = true;
            }
        }
        $paths = array_keys($paths);
        sort($paths);

        return $paths;
    }
}
