<?php

namespace App\Services\Storage;

use App\Models\QuarantinedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Quarantine folder for files that must no longer be reachable but are not
 * deleted yet: storage/app/trash on the private "local" disk, which is never
 * served through /storage.
 *
 * - blockPublicFile(): called when data with a file on the "public" disk is
 *   deleted (gambar pelatihan/submateri, background sertifikat, file Informasi
 *   SMKPO), so the old /storage/... URL answers 404 right away;
 * - storage:orphans --force moves files no table refers to here as well.
 *
 * Each move is recorded in quarantined_files (original disk and path, new path).
 * The file is deleted for good by files:purge-deleted (DeletedFilePurger) after
 * FILE_PURGE_AFTER_DAYS. The database value of the data is not changed.
 */
class FileQuarantine
{
    public const DISK = 'local';
    public const DIRECTORY = 'trash';

    /** Disks a file may be quarantined from. */
    public const SOURCE_DISKS = ['public', 'local'];

    public function __construct(private FileReferences $references)
    {
    }

    /**
     * Move the public file of deleted data to quarantine, unless data that is
     * not deleted still uses the same file. Never throws: deleting the data
     * must not fail because of the file; a file left behind is picked up again
     * by files:purge-deleted.
     *
     * @return bool true when the file was moved
     */
    public function blockPublicFile(?string $path, string $sourceTable, ?string $sourceId): bool
    {
        try {
            if (!FileReferences::isSafePath($path) || !Storage::disk('public')->exists($path)) {
                return false;
            }
            if ($this->references->isInUse($path)) {
                return false;
            }

            return $this->move('public', $path, QuarantinedFile::REASON_DELETED, $sourceTable, $sourceId) !== null;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Move a file to quarantine and record it. Returns null when the file does
     * not exist; throws when it could not be moved (the original is then kept).
     */
    public function move(string $disk, string $path, string $reason, ?string $sourceTable = null, ?string $sourceId = null): ?QuarantinedFile
    {
        if (!$this->isMovable($disk, $path)) {
            throw new \InvalidArgumentException('Path file tidak valid.');
        }

        $source = Storage::disk($disk);
        if (!$source->exists($path)) {
            return null;
        }

        $target = Storage::disk(self::DISK);
        $quarantinePath = self::DIRECTORY.'/'.$disk.'/'.$path;
        if ($target->exists($quarantinePath)) {
            $quarantinePath = self::DIRECTORY.'/'.$disk.'/'.Str::lower(Str::random(10)).'/'.$path;
        }

        $size = $source->size($path);
        $stream = $source->readStream($path);
        $written = $stream !== null && $target->writeStream($quarantinePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        if (!$written || $target->size($quarantinePath) !== $size) {
            $target->delete($quarantinePath);
            throw new \RuntimeException('File gagal dipindah ke karantina: '.$path);
        }
        if (!$source->delete($path) || $source->exists($path)) {
            // Keep a single copy: the original stays where it was.
            $target->delete($quarantinePath);
            throw new \RuntimeException('File asli gagal dihapus setelah disalin ke karantina: '.$path);
        }

        $record = QuarantinedFile::create([
            'disk' => $disk,
            'path' => $path,
            'quarantine_path' => $quarantinePath,
            'reason' => $reason,
            'source_table' => $sourceTable,
            'source_id' => $sourceId,
            'size' => $size,
            'quarantined_at' => now(),
        ]);

        Log::info('Retensi file: file dipindah ke karantina', [
            'reason' => $reason,
            'disk' => $disk,
            'path' => $path,
            'quarantine_path' => $quarantinePath,
            'source' => $sourceTable ? $sourceTable.':'.$sourceId : null,
        ]);

        return $record;
    }

    /**
     * Absolute path of the quarantined copy of a file that was on the given
     * disk, or null when there is none (never quarantined, or already purged).
     */
    public function locate(string $disk, ?string $path): ?string
    {
        if (!FileReferences::isSafePath($path)) {
            return null;
        }

        $records = QuarantinedFile::where('disk', $disk)->where('path', $path)->whereNull('purged_at')
            ->orderBy('quarantined_at', 'desc')->get();
        foreach ($records as $record) {
            $full = $this->absoluteQuarantinePath($record->quarantine_path);
            if ($full !== null) {
                return $full;
            }
        }

        return null;
    }

    /** Quarantined copies of a file that are not purged yet. */
    public function copiesOf(string $disk, string $path)
    {
        return QuarantinedFile::where('disk', $disk)->where('path', $path)->whereNull('purged_at')->get();
    }

    /**
     * Delete a quarantined copy for good and mark it purged.
     *
     * @return bool|null true = deleted, null = the copy no longer existed, false = delete failed
     */
    public function purge(QuarantinedFile $record): ?bool
    {
        $storage = Storage::disk(self::DISK);
        $path = $record->quarantine_path;
        if (!$this->isQuarantinePath($path)) {
            return false;
        }

        $existed = $storage->exists($path);
        if ($existed && (!$storage->delete($path) || $storage->exists($path))) {
            return false;
        }

        $record->purged_at = now();
        $record->save();

        return $existed ? true : null;
    }

    public function isQuarantinePath(?string $path): bool
    {
        return FileReferences::isSafePath($path) && Str::startsWith($path, self::DIRECTORY.'/');
    }

    private function absoluteQuarantinePath(?string $path): ?string
    {
        if (!$this->isQuarantinePath($path)) {
            return null;
        }
        $storage = Storage::disk(self::DISK);
        $root = realpath($storage->path(self::DIRECTORY));
        $full = realpath($storage->path($path));
        if ($root === false || $full === false || !is_file($full) || !Str::startsWith($full, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $full;
    }

    /**
     * Only safe relative paths on a known disk, never the quarantine folder itself
     * and never the public folder through the "local" disk (it is the "public" disk).
     */
    private function isMovable(string $disk, string $path): bool
    {
        if (!in_array($disk, self::SOURCE_DISKS, true) || !FileReferences::isSafePath($path)) {
            return false;
        }
        if ($disk === self::DISK && (Str::startsWith($path, self::DIRECTORY.'/') || Str::startsWith($path, 'public/'))) {
            return false;
        }

        return true;
    }
}
