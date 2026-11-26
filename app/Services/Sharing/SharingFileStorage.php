<?php

namespace App\Services\Sharing;

use App\Models\Sharing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Where the files of Informasi SMKPO (sharing_document) are stored.
 *
 * - Public: disk "public" (storage/app/public/sharing/...), so the direct link
 *   /storage/sharing/... works without login, as before.
 * - Private: disk "local" (storage/app/sharing/...), never reachable through
 *   /storage; the file is only served by file.preview / downloadSmkpo, which
 *   require login.
 *
 * The relative path in the database is the same on both disks. Access is
 * Private when the entry itself or any folder above it is not Public
 * (category 1 = Public, every other value = Private, same rule as the
 * Public/Private badge and the Informasi SMKPO dashboard): a Public sub folder
 * inside a Private folder is Private too.
 *
 * Reads look on the disk that matches the access first and then on the other
 * one, so a file whose move failed (or has not been moved yet by
 * `php artisan sharing:sync-access`) can still be opened by logged-in users.
 */
class SharingFileStorage
{
    public const PUBLIC_DISK = 'public';
    public const PRIVATE_DISK = 'local';
    public const DIRECTORY = 'sharing';
    public const PUBLIC_CATEGORY = 1;

    /** @var array<string, array{parent: ?string, category: mixed}>|null */
    private ?array $tree = null;

    /** @var array<string, bool> */
    private array $privateCache = [];

    public static function isSafePath(?string $path): bool
    {
        return is_string($path)
            && strlen($path) <= 500
            && Str::startsWith($path, self::DIRECTORY.'/')
            && !Str::contains($path, ['..', '\\', "\0", '//'])
            && trim(Str::after($path, self::DIRECTORY.'/'), '/') !== '';
    }

    public static function diskName(bool $private): string
    {
        return $private ? self::PRIVATE_DISK : self::PUBLIC_DISK;
    }

    public static function isPublicCategory($category): bool
    {
        return (string) $category === (string) self::PUBLIC_CATEGORY;
    }

    /** Drop the cached folder tree (after categories changed). */
    public function refresh(): self
    {
        $this->tree = null;
        $this->privateCache = [];

        return $this;
    }

    /**
     * True when the entry (folder or file) is Private: its own category or the
     * category of any folder above it is not Public. $override replaces the
     * category of one entry (to preview a change before it is saved).
     *
     * @param array<string, mixed> $override id => category
     */
    public function isPrivate(Sharing|string $entry, array $override = []): bool
    {
        $id = $entry instanceof Sharing ? (string) $entry->id : $entry;
        $tree = $this->tree();
        if ($entry instanceof Sharing && !isset($tree[$id])) {
            // Not saved yet: own category, then the folder it goes into.
            if (!self::isPublicCategory($entry->category)) {
                return true;
            }

            return $entry->parent_id ? $this->isPrivate((string) $entry->parent_id, $override) : false;
        }

        $useCache = $override === [];
        if ($useCache && isset($this->privateCache[$id])) {
            return $this->privateCache[$id];
        }

        $seen = [];
        $current = $id;
        $private = false;
        while ($current !== null && isset($tree[$current]) && !isset($seen[$current])) {
            $seen[$current] = true;
            $category = array_key_exists($current, $override) ? $override[$current] : $tree[$current]['category'];
            if (!self::isPublicCategory($category)) {
                $private = true;
                break;
            }
            $current = $tree[$current]['parent'];
        }
        if ($current !== null && !isset($tree[$current]) && !$private) {
            // The parent row does not exist (broken data): be strict.
            $private = true;
        }

        if ($useCache) {
            $this->privateCache[$id] = $private;
        }

        return $private;
    }

    /**
     * Store an uploaded file on the disk that matches the access of the folder.
     * Returns the relative path. Throws when the file could not be written.
     */
    public function store(UploadedFile $uploaded, string $directory, string $filename, bool $private): string
    {
        $path = $directory.'/'.$filename;
        if (!self::isSafePath($path)) {
            throw new \InvalidArgumentException('Path file tidak valid.');
        }
        $stored = $uploaded->storeAs($directory, $filename, self::diskName($private));
        if ($stored === false) {
            throw new \RuntimeException('File gagal disimpan.');
        }

        return $path;
    }

    /**
     * Absolute path of the file of an entry, only inside the sharing folder of
     * either disk (disk of its access first). Null when there is none.
     */
    public function absolutePath(Sharing $entry): ?string
    {
        $path = (string) $entry->file;
        if (!self::isSafePath($path)) {
            return null;
        }
        $private = $this->isPrivate($entry);
        foreach ([self::diskName($private), self::diskName(!$private)] as $disk) {
            $storage = Storage::disk($disk);
            $root = realpath($storage->path(self::DIRECTORY));
            $full = realpath($storage->path($path));
            if ($root !== false && $full !== false && is_file($full) && Str::startsWith($full, $root.DIRECTORY_SEPARATOR)) {
                return $full;
            }
        }

        return null;
    }

    /**
     * Active files at or below the entry that are on the wrong disk for the
     * given access ($override: categories not saved yet). Files that exist on
     * neither disk are not counted.
     *
     * @param array<string, mixed> $override
     * @return array<string, array{path: string, private: bool}> id => target
     */
    public function misplaced(Sharing $entry, array $override = []): array
    {
        $result = [];
        foreach ($this->activeFilesBelow($entry) as $id => $path) {
            if (!self::isSafePath($path)) {
                continue;
            }
            $private = $this->isPrivate($id, $override);
            $wrong = Storage::disk(self::diskName(!$private));
            if ($wrong->exists($path)) {
                $result[$id] = ['path' => $path, 'private' => $private];
            }
        }

        return $result;
    }

    /**
     * Move every active file at or below the entry to the disk of its access.
     *
     * @return array{moved: int, failed: int, failed_paths: string[]}
     */
    public function sync(Sharing $entry): array
    {
        $this->refresh();
        $moved = 0;
        $failed = [];
        foreach ($this->misplaced($entry) as $target) {
            $status = $this->moveTo($target['path'], $target['private']);
            if ($status === 'moved') {
                $moved++;
            } elseif ($status === 'failed' || $status === 'conflict') {
                $failed[] = $target['path'];
            }
        }

        return ['moved' => $moved, 'failed' => count($failed), 'failed_paths' => $failed];
    }

    /**
     * Move one file to the disk of the given access. Copy, check the size, then
     * delete the source; the source is kept when anything fails.
     *
     * @return string moved | already | missing | conflict | failed
     */
    public function moveTo(string $path, bool $private): string
    {
        if (!self::isSafePath($path)) {
            return 'failed';
        }
        $source = Storage::disk(self::diskName(!$private));
        $target = Storage::disk(self::diskName($private));

        try {
            if (!$source->exists($path)) {
                return $target->exists($path) ? 'already' : 'missing';
            }
            if ($target->exists($path)) {
                // Same file on both disks (an earlier move that could not delete the source).
                if ($target->size($path) === $source->size($path) && $source->delete($path) && !$source->exists($path)) {
                    return 'moved';
                }
                Log::warning('Informasi SMKPO: file ada di kedua disk dengan isi berbeda', ['path' => $path]);

                return 'conflict';
            }

            $size = $source->size($path);
            $stream = $source->readStream($path);
            $written = $stream !== null && $target->writeStream($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (!$written || $target->size($path) !== $size) {
                $target->delete($path);
                Log::error('Informasi SMKPO: file gagal disalin', ['path' => $path, 'to' => self::diskName($private)]);

                return 'failed';
            }
            if (!$source->delete($path) || $source->exists($path)) {
                // Keep a single copy where it was.
                $target->delete($path);
                Log::error('Informasi SMKPO: file asli gagal dihapus setelah disalin', ['path' => $path]);

                return 'failed';
            }
        } catch (\Throwable $e) {
            report($e);

            return 'failed';
        }

        Log::info('Informasi SMKPO: file dipindah', ['path' => $path, 'to' => self::diskName($private)]);

        return 'moved';
    }

    /**
     * Active (not deleted) file entries at or below the entry, also below
     * folders that are deleted, keyed by id.
     *
     * @return array<string, string> id => path
     */
    public function activeFilesBelow(Sharing $entry): array
    {
        $files = [];
        if (!empty($entry->file)) {
            if (is_null($entry->deleted_at)) {
                $files[(string) $entry->id] = (string) $entry->file;
            }

            return $files;
        }

        $seen = [(string) $entry->id => true];
        $level = [(string) $entry->id];
        while ($level) {
            $children = collect();
            foreach (array_chunk($level, 500) as $chunk) {
                $children = $children->concat(Sharing::whereIn('parent_id', $chunk)->get(['id', 'file', 'deleted_at']));
            }
            $level = [];
            foreach ($children as $child) {
                $id = (string) $child->id;
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                if (!empty($child->file)) {
                    if (is_null($child->deleted_at)) {
                        $files[$id] = (string) $child->file;
                    }
                } else {
                    $level[] = $id;
                }
            }
        }

        return $files;
    }

    /** @return array<string, array{parent: ?string, category: mixed}> */
    private function tree(): array
    {
        if ($this->tree === null) {
            $this->tree = [];
            foreach (Sharing::query()->toBase()->get(['id', 'parent_id', 'category']) as $row) {
                $this->tree[(string) $row->id] = [
                    'parent' => $row->parent_id !== null ? (string) $row->parent_id : null,
                    'category' => $row->category,
                ];
            }
        }

        return $this->tree;
    }
}
