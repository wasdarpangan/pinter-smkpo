<?php

namespace App\Services\Upload;

use App\Models\Apps;
use App\Rules\AllowedUpload;
use Illuminate\Support\Facades\Schema;

/**
 * Effective upload rules of every upload point of the application.
 *
 * Global settings (Pengaturan -> Batas Upload, Super Admin only) hold a maximum
 * size in MB and the allowed file types picked from the fixed list in
 * config/upload.php. Each upload point keeps its own function-specific types and
 * size; the effective rule is:
 *
 *   types = own types AND globally allowed types
 *   size  = min(own size, global size, PHP limit of the server)
 *
 * The web server in front of PHP (Nginx/Apache) may have a lower limit that the
 * application cannot detect; uploads therefore always show the effective limit
 * and an explicit message when a request is rejected for its size.
 */
class UploadPolicy
{
    /** @var array{max_mb:int,types:array<int,string>}|null */
    private $global;

    /** Catalog of selectable types: key => [label, extensions, group]. */
    public function catalog(): array
    {
        return (array) config('upload.types', []);
    }

    /** Upload points: key => [label, types, max_kb]. */
    public function points(): array
    {
        return (array) config('upload.points', []);
    }

    /** @return array{max_mb:int,types:array<int,string>} */
    public function global(): array
    {
        if ($this->global !== null) {
            return $this->global;
        }

        $maxMb = null;
        $types = null;
        try {
            if (Schema::hasColumn('apps', 'upload_max_size_mb')) {
                $apps = Apps::query()->select(['upload_max_size_mb', 'upload_allowed_types'])->first();
                if ($apps) {
                    $maxMb = $apps->upload_max_size_mb;
                    $types = is_string($apps->upload_allowed_types) ? json_decode($apps->upload_allowed_types, true) : null;
                }
            }
        } catch (\Throwable $throwable) {
            // Settings table not reachable: fall back to the defaults below.
        }

        $catalog = array_keys($this->catalog());
        $types = is_array($types) ? array_values(array_intersect($catalog, $types)) : $catalog;
        $maxMb = (is_numeric($maxMb) && (int) $maxMb > 0) ? (int) $maxMb : (int) config('upload.default_max_mb', 50);

        return $this->global = ['max_mb' => $maxMb, 'types' => $types];
    }

    /** Forget the per-request copy after the settings are saved. */
    public function refresh(): void
    {
        $this->global = null;
    }

    /**
     * PHP limit of the server in KB: the smaller of upload_max_filesize and
     * post_max_size (0 = unlimited is ignored). Null when nothing is set.
     */
    public function serverLimitKb(): ?int
    {
        $configured = config('upload.server_limit_mb');
        if (is_numeric($configured) && (int) $configured > 0) {
            return (int) $configured * 1024;
        }

        $limits = array_filter([
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
        ]);

        return $limits ? intdiv(min($limits), 1024) : null;
    }

    /** Largest value the Super Admin may save, in whole MB. */
    public function serverLimitMb(): ?int
    {
        $kb = $this->serverLimitKb();

        return $kb === null ? null : max(1, intdiv($kb, 1024));
    }

    /** Catalog type keys still allowed for the point. */
    public function types(string $point): array
    {
        $own = $this->point($point)['types'] ?? [];

        return array_values(array_intersect($own, $this->global()['types']));
    }

    /** File extensions accepted by the point, lowercase. */
    public function extensions(string $point): array
    {
        $catalog = $this->catalog();
        $extensions = [];
        foreach ($this->types($point) as $type) {
            foreach ($catalog[$type]['extensions'] ?? [] as $extension) {
                $extensions[] = strtolower($extension);
            }
        }

        return array_values(array_unique($extensions));
    }

    /** Effective maximum size of the point in KB. */
    public function maxKb(string $point): int
    {
        $limits = [$this->global()['max_mb'] * 1024];
        $own = $this->point($point)['max_kb'] ?? null;
        if (is_numeric($own) && (int) $own > 0) {
            $limits[] = (int) $own;
        }
        $server = $this->serverLimitKb();
        if ($server !== null) {
            $limits[] = $server;
        }

        return (int) min($limits);
    }

    /** Points that would accept no file type at all with the given global types. */
    public function pointsClosedBy(array $globalTypes): array
    {
        $closed = [];
        foreach ($this->points() as $key => $point) {
            if (!array_intersect($point['types'] ?? [], $globalTypes)) {
                $closed[$key] = $point['label'];
            }
        }

        return $closed;
    }

    /**
     * Validation rules of an upload field.
     *
     * @return array<int, mixed>
     */
    public function rules(string $point, bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            // Type, size, content and script checks with explicit messages.
            new AllowedUpload($this, $point),
        ];
    }

    /** Validation messages of an upload field, with the effective limit spelled out. */
    public function messages(string $field, string $point): array
    {
        return [
            $field.'.required' => 'Wajib diisi!',
            $field.'.file' => $this->tooLargeMessage($point),
            $field.'.uploaded' => $this->tooLargeMessage($point),
        ];
    }

    /** Message for a file the server refused to receive (PHP or web server limit). */
    public function tooLargeMessage(?string $point = null): string
    {
        $size = $point ? self::formatKb($this->maxKb($point)) : null;
        $server = $this->serverLimitKb();

        $message = 'File gagal diunggah karena ukurannya melebihi batas server';
        if ($server !== null) {
            $message .= ' ('.self::formatKb($server).')';
        }
        $message .= '.';
        if ($size) {
            $message .= ' Batas upload ini '.$size.'.';
        }

        return $message.' Batas web server (Nginx/Apache) bisa lebih kecil; bila file di bawah batas tetap gagal, hubungi pengelola server.';
    }

    /** Short hint shown under an upload field: allowed formats and maximum size. */
    public function hint(string $point): string
    {
        $types = array_map(fn ($type) => $this->catalog()[$type]['label'] ?? $type, $this->types($point));
        if (!$types) {
            return 'Upload ini sedang dinonaktifkan oleh pengaturan Batas Upload.';
        }

        return 'Format: '.implode(', ', $types).'. Maksimal '.self::formatKb($this->maxKb($point)).'.';
    }

    /** HTML attributes for the file input: accept list and limits read by public/js/upload-limit.js. */
    public function attributes(string $point): array
    {
        return [
            'accept' => implode(',', array_map(fn ($extension) => '.'.$extension, $this->extensions($point))),
            'data-upload-max-kb' => (string) $this->maxKb($point),
            'data-upload-extensions' => implode(',', $this->extensions($point)),
            'data-upload-hint' => $this->hint($point),
        ];
    }

    /** Same attributes as an escaped HTML attribute string, for plain <input> tags. */
    public function attributesHtml(string $point): string
    {
        $html = [];
        foreach ($this->attributes($point) as $name => $value) {
            $html[] = $name.'="'.e($value).'"';
        }

        return implode(' ', $html);
    }

    public function point(string $point): array
    {
        $points = $this->points();
        if (!isset($points[$point])) {
            throw new \InvalidArgumentException('Unknown upload point: '.$point);
        }

        return $points[$point];
    }

    /** Size of an actual file, e.g. 7,2 MB or 350 KB. */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return rtrim(rtrim(number_format($bytes / 1048576, 1, ',', ''), '0'), ',').' MB';
        }

        return max(1, (int) ceil($bytes / 1024)).' KB';
    }

    public static function formatKb(int $kb): string
    {
        if ($kb >= 1024 && $kb % 1024 === 0) {
            return ($kb / 1024).' MB';
        }
        if ($kb >= 1024) {
            return rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB';
        }

        return $kb.' KB';
    }

    /** php.ini shorthand (e.g. 64M) to bytes; 0 for empty/unlimited. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;
        switch ($unit) {
            case 'g': return $number * 1024 * 1024 * 1024;
            case 'm': return $number * 1024 * 1024;
            case 'k': return $number * 1024;
            default: return $number;
        }
    }
}
