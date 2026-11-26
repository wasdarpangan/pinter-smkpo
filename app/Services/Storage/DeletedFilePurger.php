<?php

namespace App\Services\Storage;

use App\Models\QuarantinedFile;
use App\Services\Learning\ContentFile;
use App\Services\Sharing\SharingFileStorage;
use App\Services\Upload\PrivateUploadFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes for good the files of data that was deleted more than
 * FILE_PURGE_AFTER_DAYS ago (config retention.file_purge_after_days), and the
 * files that were moved to quarantine that long ago (storage:orphans).
 *
 * - Not deleted: a file that data which is not deleted still uses
 *   (FileReferences::isInUse), and the background / signature specimen of a
 *   course that has at least one issued certificate (also through a sub-course).
 * - Public files of deleted data that are not expired yet are moved to
 *   quarantine, for data deleted before this was done at delete time.
 * - Safe to run again: a file that is already gone is skipped. Every file that
 *   is deleted or moved is written to the application log.
 *
 * Runs automatically once a day without cron (scheduleDailyPurge(), same
 * pattern as PendingRegistrationPurger), or by `php artisan files:purge-deleted`.
 */
class DeletedFilePurger
{
    public const CACHE_KEY = 'storage:purge-deleted-files';

    public const KIND_PUBLIC = 'public';
    public const KIND_CONTENT = 'content';
    public const KIND_TICKET = 'ticket';
    public const KIND_SIGN = 'sign';
    /** Informasi SMKPO: Public files on the public disk, Private files on the private disk. */
    public const KIND_SHARING = 'sharing';

    /** Data whose files are deleted after the retention period. */
    public const SOURCES = [
        ['table' => 'contents', 'column' => 'file', 'label' => 'Materi', 'kind' => self::KIND_CONTENT, 'certificate' => false],
        ['table' => 'courses', 'column' => 'image', 'label' => 'Gambar pelatihan/submateri', 'kind' => self::KIND_PUBLIC, 'certificate' => false],
        ['table' => 'courses', 'column' => 'certificate_bg', 'label' => 'Background sertifikat', 'kind' => self::KIND_PUBLIC, 'certificate' => true],
        ['table' => 'courses', 'column' => 'certificate_sign', 'label' => 'Spesimen TTD sertifikat', 'kind' => self::KIND_SIGN, 'certificate' => true],
        ['table' => 'sharing_document', 'column' => 'file', 'label' => 'Informasi SMKPO', 'kind' => self::KIND_SHARING, 'certificate' => false],
        ['table' => 'tickets', 'column' => 'file_support', 'label' => 'Lampiran tiket', 'kind' => self::KIND_TICKET, 'certificate' => false],
    ];

    /** @var array<string, bool> */
    private $issued = [];

    public function __construct(
        private FileReferences $references,
        private FileQuarantine $quarantine,
        private CertificateAssets $certificates,
        private ContentFile $contentFiles,
        private PrivateUploadFile $uploads
    ) {
    }

    public static function retentionDays(): int
    {
        return max(1, (int) config('retention.file_purge_after_days', 30));
    }

    public static function batchSize(): int
    {
        return max(1, (int) config('retention.purge_batch_size', 100));
    }

    public function scheduleDailyPurge(): void
    {
        // Atomic on the file and redis cache stores: concurrent requests start at most one purge.
        if (!Cache::add(self::CACHE_KEY, 1, now()->addDay())) {
            return;
        }

        // Terminating callbacks stay registered on a long-lived application
        // instance (tests, workers): run this one only once.
        $done = false;
        app()->terminating(function () use (&$done) {
            if ($done) {
                return;
            }
            $done = true;

            try {
                $result = $this->run(true, self::batchSize());
                if ($result['backlog']) {
                    // Backlog left: let the next visitor continue instead of waiting a day.
                    Cache::forget(self::CACHE_KEY);
                }
            } catch (\Throwable $e) {
                // Let the next visitor try again instead of waiting a whole day.
                Cache::forget(self::CACHE_KEY);
                report($e);
            }
        });
    }

    /**
     * Report (force = false) or delete/move the files (force = true).
     *
     * @param  int|null  $limit  maximum number of files deleted or moved (null = no limit)
     * @param  callable|null  $report  fn(string $status, array $item) for every file looked at
     * @return array{deleted:int,blocked:int,kept_certificate:int,kept_in_use:int,failed:int,backlog:bool,bytes:int}
     */
    public function run(bool $force, ?int $limit = null, ?callable $report = null): array
    {
        $this->issued = [];
        $report = $report ?? function () {
        };
        $cutoff = now()->subDays(self::retentionDays());
        $summary = ['deleted' => 0, 'blocked' => 0, 'kept_certificate' => 0, 'kept_in_use' => 0, 'failed' => 0, 'backlog' => false, 'bytes' => 0];
        $actions = 0;

        $limitReached = function () use (&$actions, $limit, &$summary) {
            if ($limit !== null && $actions >= $limit) {
                $summary['backlog'] = true;

                return true;
            }

            return false;
        };

        foreach (self::SOURCES as $source) {
            if (!$this->sourceExists($source)) {
                continue;
            }

            $columns = array_values(array_unique(['id', 'deleted_at', $source['column'], ...($source['table'] === 'courses' ? ['course_id'] : [])]));
            $rows = DB::table($source['table'])
                ->whereNotNull('deleted_at')
                ->whereNotNull($source['column'])
                ->where($source['column'], '!=', '')
                ->select($columns)
                ->lazyById(500, 'id');

            foreach ($rows as $row) {
                $path = (string) $row->{$source['column']};
                $locations = $this->existingLocations($source['kind'], $path);
                if ($locations === []) {
                    continue; // Already gone (or never stored): nothing to do.
                }

                $deletedAt = Carbon::parse($row->deleted_at);
                $item = [
                    'label' => $source['label'],
                    'table' => $source['table'],
                    'id' => $row->id,
                    'path' => $path,
                    'deleted_at' => $deletedAt->format('Y-m-d H:i:s'),
                    'size' => $this->size($locations),
                ];

                if ($this->references->isInUse($path)) {
                    $summary['kept_in_use']++;
                    $report('kept_in_use', $item);
                    continue;
                }

                $onPublicDisk = in_array($source['kind'], [self::KIND_PUBLIC, self::KIND_SHARING], true) && $this->hasLocation($locations, 'public');
                $keepForCertificate = $source['certificate'] && $this->hasIssuedCertificate($row);
                $expired = $deletedAt->lt($cutoff);

                if ($keepForCertificate || !$expired) {
                    if ($keepForCertificate) {
                        $summary['kept_certificate']++;
                        $report('kept_certificate', $item);
                    }
                    // Kept for now, but a public file of deleted data must not stay reachable by URL.
                    if ($onPublicDisk) {
                        if ($limitReached()) {
                            return $summary;
                        }
                        if (!$force) {
                            $report('would_block', $item);
                            continue;
                        }
                        $actions++;
                        if ($this->quarantine->blockPublicFile($path, $source['table'], $row->id)) {
                            $summary['blocked']++;
                            $report('blocked', $item);
                        } else {
                            $summary['failed']++;
                            $report('failed', $item);
                        }
                    }
                    continue;
                }

                if ($limitReached()) {
                    return $summary;
                }
                if (!$force) {
                    $report('would_delete', $item);
                    continue;
                }
                $actions++;
                if ($this->deleteLocations($locations, $item)) {
                    $summary['deleted']++;
                    $summary['bytes'] += $item['size'];
                    $report('deleted', $item);
                } else {
                    $summary['failed']++;
                    $report('failed', $item);
                }
            }
        }

        foreach ($this->expiredQuarantine($cutoff) as $record) {
            $item = [
                'label' => $record->reason === QuarantinedFile::REASON_ORPHAN ? 'Karantina (file yatim)' : 'Karantina (data dihapus)',
                'table' => 'quarantined_files',
                'id' => $record->id,
                'path' => $record->quarantine_path,
                'deleted_at' => $record->quarantined_at->format('Y-m-d H:i:s'),
                'size' => (int) $record->size,
            ];
            if ($limitReached()) {
                return $summary;
            }
            if (!$force) {
                $report('would_delete', $item);
                continue;
            }
            $actions++;
            $result = $this->quarantine->purge($record);
            if ($result === false) {
                $summary['failed']++;
                $report('failed', $item);
                continue;
            }
            if ($result === true) {
                $summary['deleted']++;
                $summary['bytes'] += $item['size'];
                $this->logDeleted('local', $record->quarantine_path, $item);
                $report('deleted', $item);
            }
        }

        return $summary;
    }

    /**
     * Quarantined files to delete: orphans quarantined before the cutoff, and
     * files of deleted data whose row no longer exists (the row of existing
     * data is handled through SOURCES, with its own exceptions).
     */
    private function expiredQuarantine(Carbon $cutoff)
    {
        if (!Schema::hasTable('quarantined_files')) {
            return [];
        }

        return QuarantinedFile::whereNull('purged_at')
            ->where('quarantined_at', '<', $cutoff)
            ->orderBy('quarantined_at')
            ->get()
            ->filter(function (QuarantinedFile $record) {
                if ($record->reason === QuarantinedFile::REASON_ORPHAN) {
                    return true;
                }

                return $record->source_table !== null
                    && $this->isSourceTable($record->source_table)
                    && !DB::table($record->source_table)->where('id', $record->source_id)->exists();
            })
            ->values();
    }

    /** Disks/paths (and quarantined copies) where the file of a row currently exists. */
    private function existingLocations(string $kind, string $path): array
    {
        if (!FileReferences::isSafePath($path)) {
            return [];
        }

        switch ($kind) {
            case self::KIND_CONTENT:
                $disks = $this->contentFiles->isMaterialPath($path) ? ['local', 'public'] : [];
                break;
            case self::KIND_TICKET:
            case self::KIND_SIGN:
                // Same rule as PrivateUploadFile::delete(): the private disk only for its own folders.
                $uploadKind = $kind === self::KIND_TICKET ? PrivateUploadFile::TICKET : PrivateUploadFile::SIGN;
                $disks = $this->uploads->isPathOf($uploadKind, $path) ? ['local', 'public'] : ['public'];
                break;
            case self::KIND_SHARING:
                $disks = SharingFileStorage::isSafePath($path) ? ['local', 'public'] : ['public'];
                break;
            default:
                $disks = ['public'];
        }

        $locations = [];
        foreach ($disks as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $locations[] = ['disk' => $disk, 'path' => $path, 'record' => null];
            }
        }
        foreach (FileQuarantine::SOURCE_DISKS as $disk) {
            foreach ($this->quarantine->copiesOf($disk, $path) as $record) {
                if (Storage::disk(FileQuarantine::DISK)->exists($record->quarantine_path)) {
                    $locations[] = ['disk' => FileQuarantine::DISK, 'path' => $record->quarantine_path, 'record' => $record];
                }
            }
        }

        return $locations;
    }

    private function deleteLocations(array $locations, array $item): bool
    {
        $ok = true;
        foreach ($locations as $location) {
            if ($location['record'] !== null) {
                if ($this->quarantine->purge($location['record']) === false) {
                    $ok = false;
                    continue;
                }
            } else {
                $storage = Storage::disk($location['disk']);
                if (!$storage->delete($location['path']) || $storage->exists($location['path'])) {
                    $ok = false;
                    continue;
                }
            }
            $this->logDeleted($location['disk'], $location['path'], $item);
        }

        return $ok;
    }

    private function logDeleted(string $disk, string $path, array $item): void
    {
        Log::info('Retensi file: file dihapus permanen', [
            'disk' => $disk,
            'path' => $path,
            'jenis' => $item['label'],
            'sumber' => $item['table'].':'.$item['id'],
            'dihapus_sejak' => $item['deleted_at'],
        ]);
    }

    private function hasLocation(array $locations, string $disk): bool
    {
        foreach ($locations as $location) {
            if ($location['disk'] === $disk && $location['record'] === null) {
                return true;
            }
        }

        return false;
    }

    private function size(array $locations): int
    {
        $bytes = 0;
        foreach ($locations as $location) {
            $bytes += (int) Storage::disk($location['disk'])->size($location['path']);
        }

        return $bytes;
    }

    /** Issued certificate for the course of the row (the parent of a sub-course), cached per run. */
    private function hasIssuedCertificate(object $row): bool
    {
        $courseId = !empty($row->course_id) ? (string) $row->course_id : (string) $row->id;
        if (!array_key_exists($courseId, $this->issued)) {
            $this->issued[$courseId] = $this->certificates->hasIssuedCertificate($courseId);
        }

        return $this->issued[$courseId];
    }

    private function sourceExists(array $source): bool
    {
        return Schema::hasTable($source['table'])
            && Schema::hasColumn($source['table'], $source['column'])
            && Schema::hasColumn($source['table'], 'deleted_at');
    }

    private function isSourceTable(string $table): bool
    {
        foreach (self::SOURCES as $source) {
            if ($source['table'] === $table) {
                return true;
            }
        }

        return false;
    }
}
