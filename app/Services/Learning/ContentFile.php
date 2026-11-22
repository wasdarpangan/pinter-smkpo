<?php

namespace App\Services\Learning;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Files of training materials (contents.file / course_user_contents.file).
 *
 * New files are stored on the private "local" disk (storage/app/course/content),
 * which is not reachable through /storage; they are only served by the
 * authenticated routes of MyCourseController / MasterDataController. Files
 * uploaded before materials became private still live on the "public" disk until
 * `php artisan content:make-private` moves them; they are read from there as a
 * fallback. The relative path in the database is the same on both disks.
 */
class ContentFile
{
    public const DIRECTORY = 'course/content';
    public const PRIVATE_DISK = 'local';
    public const LEGACY_DISK = 'public';

    /** Store an uploaded material and return its relative path. */
    public function store(UploadedFile $uploaded): string
    {
        $filename = $this->filename($uploaded);
        $uploaded->storeAs(self::DIRECTORY, $filename, self::PRIVATE_DISK);

        return self::DIRECTORY.'/'.$filename;
    }

    /**
     * Same as store(), but throws when the file could not be written. Used when
     * the new file replaces an existing one, so the old file is never deleted
     * for a new file that does not exist.
     */
    public function storeOrFail(UploadedFile $uploaded): string
    {
        $filename = $this->filename($uploaded);
        if ($uploaded->storeAs(self::DIRECTORY, $filename, self::PRIVATE_DISK) === false) {
            throw new \RuntimeException('File materi gagal disimpan.');
        }

        return self::DIRECTORY.'/'.$filename;
    }

    private function filename(UploadedFile $uploaded): string
    {
        $extension = strtolower($uploaded->getClientOriginalExtension());
        $exp = explode('-', Str::uuid()->toString());
        $filename = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);

        return $exp[0].'-'.Str::slug($filename).'.'.$extension;
    }

    /** Delete a material file from whichever disk holds it. */
    public function delete(?string $path): void
    {
        if (!$this->isMaterialPath($path)) {
            return;
        }
        foreach ([self::PRIVATE_DISK, self::LEGACY_DISK] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    /** Absolute path of a material file, or null when it does not exist. */
    public function absolutePath(?string $path): ?string
    {
        if (!$this->isMaterialPath($path)) {
            return null;
        }
        foreach ([self::PRIVATE_DISK, self::LEGACY_DISK] as $disk) {
            $root = realpath(Storage::disk($disk)->path(self::DIRECTORY));
            $full = realpath(Storage::disk($disk)->path($path));
            if ($root !== false && $full !== false && is_file($full) && Str::startsWith($full, $root.DIRECTORY_SEPARATOR)) {
                return $full;
            }
        }

        return null;
    }

    /**
     * Serve a material inline (never as an attachment). Range requests are
     * supported by BinaryFileResponse, so video seeking keeps working.
     */
    public function response(?string $path): BinaryFileResponse
    {
        $full = $this->absolutePath($path);
        if ($full === null) {
            abort(404);
        }

        $mime = mime_content_type($full) ?: 'application/octet-stream';
        // Never let the browser render an uploaded file as a page.
        if (Str::startsWith($mime, ['text/', 'image/svg']) || in_array($mime, ['application/xhtml+xml', 'application/xml', 'application/javascript'], true)) {
            $mime = 'application/octet-stream';
        }

        $response = new BinaryFileResponse($full, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], false, 'inline');

        return $response;
    }

    /** Only files below course/content/ are materials (no traversal, no other folders). */
    public function isMaterialPath(?string $path): bool
    {
        return is_string($path)
            && Str::startsWith($path, self::DIRECTORY.'/')
            && !Str::contains($path, ['..', '\\', "\0"]);
    }
}
