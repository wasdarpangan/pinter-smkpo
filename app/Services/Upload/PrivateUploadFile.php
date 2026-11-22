<?php

namespace App\Services\Upload;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Uploads that contain personal or sensitive data:
 *
 * - surat tugas registrasi (users.file_letter_assignment, "letter_of_assignment/<file>");
 * - lampiran tiket (tickets.file_support, "ticket/fs/<file>");
 * - foto profil (users.profile_photo_path holds only the file name, folder "profile/");
 * - spesimen tanda tangan sertifikat (courses.certificate_sign, "course/certificate/<file>").
 *
 * New files are stored on the private "local" disk (storage/app), which is not
 * reachable through /storage; they are only served by the authenticated routes
 * of PrivateFileController, or read by the server (signature in the certificate
 * PDF). Files uploaded before these uploads became private still live on the
 * "public" disk until `php artisan uploads:make-private` moves them; they are
 * read from there as a fallback. The relative path in the database is the same
 * on both disks. Same pattern as App\Services\Learning\ContentFile.
 */
class PrivateUploadFile
{
    public const PRIVATE_DISK = 'local';
    public const LEGACY_DISK = 'public';

    public const LETTER = 'letter';
    public const TICKET = 'ticket';
    public const PROFILE = 'profile';
    public const SIGN = 'sign';

    /** Folder of each kind, identical on both disks. */
    public const DIRECTORIES = [
        self::LETTER => 'letter_of_assignment',
        self::TICKET => 'ticket/fs',
        self::PROFILE => 'profile',
        self::SIGN => 'course/certificate',
    ];

    /** MIME types accepted as an embedded signature image. */
    private const SIGN_MIME = ['image/png', 'image/jpeg'];

    /**
     * Store an uploaded file of the given kind under the given file name (the
     * caller keeps its existing naming) and return its relative path.
     */
    public function store(string $kind, UploadedFile $uploaded, string $filename): string
    {
        $path = $this->directory($kind).'/'.$filename;
        $this->write($kind, $uploaded, $path);

        return $path;
    }

    /**
     * Same as store(), but throws when the file could not be written. Used when
     * a stored file replaces an existing one, so the old file is never deleted
     * for a new file that does not exist.
     */
    public function storeOrFail(string $kind, UploadedFile $uploaded, string $filename): string
    {
        $path = $this->directory($kind).'/'.$filename;
        if (!$this->write($kind, $uploaded, $path)) {
            throw new \RuntimeException('File gagal disimpan.');
        }

        return $path;
    }

    private function write(string $kind, UploadedFile $uploaded, string $path): bool
    {
        if (!$this->isPathOf($kind, $path)) {
            throw new \InvalidArgumentException('Nama file tidak valid.');
        }

        return (bool) Storage::disk(self::PRIVATE_DISK)->put($path, file_get_contents($uploaded->getRealPath()));
    }

    /** Relative path of a profile photo (the database only holds the file name). */
    public function profilePath(?string $filename): ?string
    {
        if (!is_string($filename) || $filename === '' || Str::contains($filename, ['/', '\\', "\0"]) || in_array($filename, ['.', '..'], true)) {
            return null;
        }

        return $this->directory(self::PROFILE).'/'.$filename;
    }

    /**
     * Delete a file from both disks. Only paths inside one of the folders above
     * are touched on the private disk; on the public disk any relative path
     * without traversal is accepted, as before these uploads became private.
     * Returns false when a file exists but could not be deleted.
     */
    public function delete(?string $path): bool
    {
        if (!$this->isSafeRelativePath($path)) {
            return true;
        }

        $ok = true;
        $disks = $this->kindOf($path) !== null ? [self::PRIVATE_DISK, self::LEGACY_DISK] : [self::LEGACY_DISK];
        foreach ($disks as $disk) {
            $storage = Storage::disk($disk);
            if ($storage->exists($path) && !$storage->delete($path)) {
                $ok = false;
            }
        }

        return $ok;
    }

    /** Absolute path of a file of the given kind (private disk first), or null when it does not exist. */
    public function absolutePath(string $kind, ?string $path): ?string
    {
        if (!$this->isPathOf($kind, $path)) {
            return null;
        }
        foreach ([self::PRIVATE_DISK, self::LEGACY_DISK] as $disk) {
            $root = realpath(Storage::disk($disk)->path($this->directory($kind)));
            $full = realpath(Storage::disk($disk)->path($path));
            if ($root !== false && $full !== false && is_file($full) && Str::startsWith($full, $root.DIRECTORY_SEPARATOR)) {
                return $full;
            }
        }

        return null;
    }

    /**
     * Serve a file inline, never as a page: text/HTML/SVG/XML is sent as a
     * download type, the browser must not sniff, and nothing is kept in a shared cache.
     */
    public function response(string $kind, ?string $path, string $cacheControl = 'private, no-store, max-age=0'): BinaryFileResponse
    {
        $full = $this->absolutePath($kind, $path);
        if ($full === null) {
            abort(404);
        }

        $mime = mime_content_type($full) ?: 'application/octet-stream';
        if (Str::startsWith($mime, ['text/', 'image/svg']) || in_array($mime, ['application/xhtml+xml', 'application/xml', 'application/javascript'], true)) {
            $mime = 'application/octet-stream';
        }

        return new BinaryFileResponse($full, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
        ], false, 'inline');
    }

    /**
     * Signature specimen as a base64 data URI for the certificate PDF, or null
     * when there is no readable png/jpg file (the PDF is then made without it).
     */
    public function signatureDataUri(?string $path): ?string
    {
        $full = $this->absolutePath(self::SIGN, $path);
        if ($full === null) {
            return null;
        }

        $mime = mime_content_type($full);
        if (!in_array($mime, self::SIGN_MIME, true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($full));
    }

    public function directory(string $kind): string
    {
        if (!isset(self::DIRECTORIES[$kind])) {
            throw new \InvalidArgumentException('Jenis file tidak dikenal.');
        }

        return self::DIRECTORIES[$kind];
    }

    /** True for a relative path directly or deeper below the folder of the kind, without traversal. */
    public function isPathOf(string $kind, ?string $path): bool
    {
        return $this->isSafeRelativePath($path)
            && Str::startsWith($path, $this->directory($kind).'/')
            && strlen($path) > strlen($this->directory($kind)) + 1;
    }

    /** Kind of a path by its folder, or null when it is not one of these uploads. */
    public function kindOf(?string $path): ?string
    {
        foreach (array_keys(self::DIRECTORIES) as $kind) {
            if ($this->isPathOf($kind, $path)) {
                return $kind;
            }
        }

        return null;
    }

    private function isSafeRelativePath(?string $path): bool
    {
        return is_string($path)
            && $path !== ''
            && !Str::startsWith($path, ['/', '.'])
            && !Str::contains($path, ['..', '\\', "\0", '//']);
    }
}
