<?php

namespace App\Rules;

use App\Services\Upload\UploadPolicy;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Upload check shared by every upload of the application, in this order:
 *
 * 1. the extension of the file name is one of the extensions allowed for the
 *    upload point (it is the name the file is stored with);
 * 2. the size is within the effective limit of the point;
 * 3. the content (file signature) matches one of the types allowed for the
 *    point, not necessarily the one of its extension: a PNG named .jpg is
 *    accepted where both jpg and png are allowed;
 * 4. the file carries no PHP open tag.
 *
 * Every message names the file, the allowed formats and the limit taken from
 * the settings (Pengaturan -> Batas Upload).
 */
class AllowedUpload implements ValidationRule
{
    /** @var UploadPolicy */
    private $policy;

    /** @var string */
    private $point;

    public function __construct(UploadPolicy $policy, string $point)
    {
        $this->policy = $policy;
        $this->point = $point;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile || !$value->isValid()) {
            return; // Reported by the "file"/"uploaded" rules.
        }

        $allowed = $this->policy->extensions($this->point);
        if (!$allowed) {
            $fail('Upload ini sedang dinonaktifkan oleh pengaturan Batas Upload. Hubungi Super Admin.');
            return;
        }

        $name = $value->getClientOriginalName();
        $formats = implode(', ', $allowed);
        $extension = strtolower((string) $value->getClientOriginalExtension());
        if (!in_array($extension, $allowed, true)) {
            $shown = $extension !== '' ? '.'.$extension : 'tanpa ekstensi';
            $fail('Format file '.$shown.' tidak didukung. Format yang diizinkan: '.$formats.'.');
            return;
        }

        $maxKb = $this->policy->maxKb($this->point);
        $size = (int) $value->getSize();
        if ($size > $maxKb * 1024) {
            $fail('Ukuran file '.UploadPolicy::formatBytes($size).' melebihi batas '.UploadPolicy::formatKb($maxKb).'. Silakan perkecil file.');
            return;
        }

        if (!self::contentMatchesAny($value->getRealPath(), $allowed)) {
            $fail('File '.$name.' tidak dapat dibaca sebagai '.self::kind($allowed).' yang valid ('.$formats.'). Pastikan file tidak rusak, lalu coba lagi.');
            return;
        }

        if (self::containsPhpTag($value->getRealPath())) {
            $fail('File ditolak karena berisi konten yang tidak diizinkan.');
        }
    }

    /** The content matches at least one of the allowed extensions. */
    public static function contentMatchesAny(string $path, array $extensions): bool
    {
        foreach ($extensions as $extension) {
            if (self::contentMatches($path, strtolower($extension))) {
                return true;
            }
        }

        return false;
    }

    /** Word used in the message: gambar, dokumen, video, or file for a mix. */
    private static function kind(array $extensions): string
    {
        $groups = [
            'gambar' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'dokumen' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
            'video' => ['mp4', 'mkv', 'avi', 'mov', 'webm', 'ogg', 'ogv'],
        ];
        foreach ($groups as $kind => $members) {
            if (!array_diff($extensions, $members)) {
                return $kind;
            }
        }

        return 'file';
    }

    /** Same guard as magicBytes(): no file may carry a PHP open tag. */
    public static function containsPhpTag(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return true;
        }
        $tail = '';
        while (!feof($handle)) {
            $chunk = $tail.(string) fread($handle, 1048576);
            if (stripos($chunk, '<?php') !== false) {
                fclose($handle);
                return true;
            }
            $tail = substr($chunk, -4);
        }
        fclose($handle);

        return false;
    }

    /** File signature check per extension. */
    public static function contentMatches(string $path, string $extension): bool
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return false;
        }
        $head = (string) fread($handle, 1024);
        fclose($handle);

        $starts = fn (string $magic) => strncmp($head, $magic, strlen($magic)) === 0;

        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return $starts("\xFF\xD8\xFF");
            case 'png':
                return $starts("\x89PNG\r\n\x1A\n");
            case 'gif':
                return $starts('GIF87a') || $starts('GIF89a');
            case 'webp':
                return $starts('RIFF') && substr($head, 8, 4) === 'WEBP';
            case 'pdf':
                // The PDF header may follow a few bytes of junk (allowed within the first 1024 bytes).
                return strpos($head, '%PDF-') !== false;
            case 'docx':
            case 'xlsx':
            case 'pptx':
                return $starts("PK\x03\x04");
            case 'doc':
            case 'xls':
            case 'ppt':
                return $starts("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
            case 'mp4':
            case 'mov':
                return in_array(substr($head, 4, 4), ['ftyp', 'moov', 'mdat', 'free', 'wide', 'skip'], true);
            case 'mkv':
            case 'webm':
                return $starts("\x1A\x45\xDF\xA3");
            case 'avi':
                return $starts('RIFF') && substr($head, 8, 4) === 'AVI ';
            case 'ogg':
            case 'ogv':
                return $starts('OggS');
            default:
                return false;
        }
    }
}
