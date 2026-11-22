<?php

namespace App\Services\Sharing;

use Carbon\Carbon;

/**
 * One folder or document of the Pusat Informasi page (read-only view model).
 * Folder counts and dates are filled in by InformationLibrary.
 */
class SharingEntry
{
    /** Extensions the preview route sends inline (FileSmkpoController::preview). */
    private const PREVIEWABLE = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'mp4', 'webm', 'ogg'];

    private const THUMBNAIL = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    private const KINDS = [
        'pdf' => ['pdf'],
        'word' => ['doc', 'docx'],
        'excel' => ['xls', 'xlsx'],
        'powerpoint' => ['ppt', 'pptx'],
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        'video' => ['mp4', 'webm', 'ogg', 'mov', 'avi'],
    ];

    private const ICONS = [
        'folder' => 'uil-folder',
        'pdf' => 'uil-file-alt',
        'word' => 'uil-file-alt',
        'excel' => 'uil-table',
        'powerpoint' => 'uil-presentation',
        'image' => 'uil-image',
        'video' => 'uil-play-circle',
        'other' => 'uil-file',
    ];

    public string $id;
    public ?string $parentId;
    public string $title;
    public ?string $file;
    public bool $isFolder;
    public string $extension = '';
    public string $kind = 'folder';
    public float $size = 0;
    public ?Carbon $createdAt;
    public ?Carbon $updatedAt;

    /** Folder only: active documents inside it, sub folders included. */
    public int $documentCount = 0;

    /** Folder: latest change of the folder or anything inside it. Document: created_at. */
    public ?Carbon $lastUpdate = null;

    /** Folder the entry sits in (null at the top level). */
    public ?SharingEntry $parent = null;

    public function __construct(object $row)
    {
        $this->id = (string) $row->id;
        $this->parentId = $row->parent_id !== null ? (string) $row->parent_id : null;
        $this->title = (string) $row->title;
        $this->file = ($row->file ?? '') !== '' ? (string) $row->file : null;
        $this->isFolder = $this->file === null;
        $this->size = (float) ($row->size ?? 0);
        $this->createdAt = $row->created_at ? Carbon::parse($row->created_at) : null;
        $this->updatedAt = $row->updated_at ? Carbon::parse($row->updated_at) : null;

        if (!$this->isFolder) {
            $extension = strtolower((string) pathinfo($this->file, PATHINFO_EXTENSION));
            if ($extension === '') {
                $extension = strtolower(trim((string) ($row->format ?? '')));
            }
            $this->extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : '';
            $this->kind = self::kindOf($this->extension);
            $this->lastUpdate = $this->createdAt;
        } else {
            $this->lastUpdate = $this->updatedAt ?: $this->createdAt;
        }
    }

    public static function kindOf(string $extension): string
    {
        foreach (self::KINDS as $kind => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $kind;
            }
        }

        return 'other';
    }

    public function icon(): string
    {
        return self::ICONS[$this->kind] ?? self::ICONS['other'];
    }

    /** Badge text: the extension in capitals, "FILE" when it is unknown. */
    public function badge(): string
    {
        return $this->extension !== '' ? strtoupper($this->extension) : 'FILE';
    }

    public function kindLabel(): string
    {
        return InformationLibrary::TYPES[$this->kind] ?? 'Folder';
    }

    public function previewable(): bool
    {
        return !$this->isFolder && in_array($this->extension, self::PREVIEWABLE, true);
    }

    public function hasThumbnail(): bool
    {
        return !$this->isFolder && in_array($this->extension, self::THUMBNAIL, true);
    }

    /** "86 KB", "2,4 MB"; empty when the size was not recorded. */
    public function humanSize(): string
    {
        $bytes = $this->size;
        if ($this->isFolder || $bytes <= 0) {
            return '';
        }
        if ($bytes < 1024) {
            return number_format($bytes, 0, ',', '.').' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format(max(1, round($bytes / 1024)), 0, ',', '.').' KB';
        }
        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1, ',', '.').' MB';
        }

        return number_format($bytes / (1024 * 1024 * 1024), 1, ',', '.').' GB';
    }

    /** "18 Nov 2026". */
    public function dateLabel(): string
    {
        return $this->lastUpdate ? $this->lastUpdate->copy()->locale('id')->translatedFormat('j M Y') : '';
    }

    /** "18 November 2026 14.05" for the title attribute. */
    public function fullDateLabel(): string
    {
        return $this->lastUpdate ? $this->lastUpdate->copy()->locale('id')->translatedFormat('j F Y H.i') : '';
    }

    public function sortKey(): string
    {
        return mb_strtolower($this->title, 'UTF-8');
    }
}
