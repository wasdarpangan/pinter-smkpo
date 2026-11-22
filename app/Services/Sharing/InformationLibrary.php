<?php

namespace App\Services\Sharing;

use App\Models\Sharing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pusat Informasi PINTeR SMKPO (participant view of sharing_document).
 *
 * All active rows are read in one query. An entry is shown only when it and
 * every folder above it are active (deleting a folder hides its contents, as
 * the folder page already answered 404). Counts, dates, breadcrumbs, search
 * results and "Dokumen terbaru" are all derived from that same set.
 */
class InformationLibrary
{
    public const TYPES = [
        'pdf' => 'PDF',
        'word' => 'Word',
        'excel' => 'Excel',
        'powerpoint' => 'PowerPoint',
        'image' => 'Gambar',
        'video' => 'Video',
        'other' => 'Lainnya',
    ];

    public const SORTS = [
        'newest' => 'Terbaru',
        'name' => 'Nama A–Z',
    ];

    public const LATEST_LIMIT = 8;

    public const NEW_DAYS = 7;

    private const QUERY_MAX_LENGTH = 100;

    /** @var array<string, SharingEntry> visible entries by id */
    private array $entries = [];

    /** @var array<string, SharingEntry[]> visible children by parent id ('' = top level) */
    private array $children = [];

    public static function load(): self
    {
        $library = new self();
        $rows = Sharing::query()
            ->whereNull('deleted_at')
            ->get(['id', 'parent_id', 'title', 'file', 'format', 'size', 'created_at', 'updated_at']);
        $library->build($rows->all());

        return $library;
    }

    /** @param object[] $rows */
    private function build(array $rows): void
    {
        $all = [];
        foreach ($rows as $row) {
            $entry = new SharingEntry($row);
            $all[$entry->id] = $entry;
        }

        // Visible = every ancestor is an active folder. The walk stops on a cycle.
        $visible = [];
        foreach ($all as $id => $entry) {
            $this->resolveVisibility($id, $all, $visible, []);
        }
        foreach ($all as $id => $entry) {
            if (!empty($visible[$id])) {
                $entry->parent = $entry->parentId !== null ? $all[$entry->parentId] : null;
                $this->entries[$id] = $entry;
                $this->children[$entry->parentId ?? ''][] = $entry;
            }
        }

        foreach ($this->children[''] ?? [] as $entry) {
            $this->aggregate($entry);
        }
    }

    private function resolveVisibility(string $id, array $all, array &$visible, array $path): bool
    {
        if (array_key_exists($id, $visible)) {
            return $visible[$id];
        }
        if (isset($path[$id]) || !isset($all[$id])) {
            return $visible[$id] = false;
        }
        $entry = $all[$id];
        if ($entry->parentId === null) {
            return $visible[$id] = true;
        }
        $parent = $all[$entry->parentId] ?? null;
        if ($parent === null || !$parent->isFolder) {
            return $visible[$id] = false;
        }
        $path[$id] = true;

        return $visible[$id] = $this->resolveVisibility($parent->id, $all, $visible, $path);
    }

    /** Fills documentCount and lastUpdate of folders (depth first). */
    private function aggregate(SharingEntry $entry): void
    {
        if (!$entry->isFolder) {
            return;
        }
        foreach ($this->children[$entry->id] ?? [] as $child) {
            $this->aggregate($child);
            $entry->documentCount += $child->isFolder ? $child->documentCount : 1;
            if ($child->lastUpdate && (!$entry->lastUpdate || $child->lastUpdate->gt($entry->lastUpdate))) {
                $entry->lastUpdate = $child->lastUpdate;
            }
        }
    }

    // ------------------------------------------------------------ filters

    /**
     * Search, type and sort from the query string. Invalid values fall back
     * to the defaults instead of failing.
     *
     * @return array{q: string, type: string, sort: string}
     */
    public static function filters(Request $request): array
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim(preg_replace('/\s+/u', ' ', $q) ?? '') : '';
        $q = mb_substr($q, 0, self::QUERY_MAX_LENGTH, 'UTF-8');

        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, self::TYPES) ? $type : 'all';

        $sort = $request->query('sort');
        $sort = is_string($sort) && array_key_exists($sort, self::SORTS) ? $sort : 'newest';

        return ['q' => $q, 'type' => $type, 'sort' => $sort];
    }

    public static function isSearching(array $filters): bool
    {
        return $filters['q'] !== '' || $filters['type'] !== 'all';
    }

    // ------------------------------------------------------------ reads

    public function folder(string $id): ?SharingEntry
    {
        $entry = $this->entries[$id] ?? null;

        return $entry && $entry->isFolder ? $entry : null;
    }

    /** A document that is shown on the page (it and every folder above it are active). */
    public function document(string $id): ?SharingEntry
    {
        $entry = $this->entries[$id] ?? null;

        return $entry && !$entry->isFolder ? $entry : null;
    }

    /** @return SharingEntry[] folders above $entry, top level first */
    public function breadcrumb(SharingEntry $entry): array
    {
        $trail = [];
        for ($parent = $entry->parent; $parent !== null; $parent = $parent->parent) {
            array_unshift($trail, $parent);
        }

        return $trail;
    }

    /** @return array{folders: int, documents: int, new: int} */
    public function stats(?Carbon $now = null): array
    {
        $since = ($now ?: now())->copy()->subDays(self::NEW_DAYS);
        $folders = $documents = $new = 0;
        foreach ($this->entries as $entry) {
            if ($entry->isFolder) {
                $folders++;
                continue;
            }
            $documents++;
            if ($entry->createdAt && $entry->createdAt->gte($since)) {
                $new++;
            }
        }

        return ['folders' => $folders, 'documents' => $documents, 'new' => $new];
    }

    /** @return string[] ids of the visible documents (files, not folders) */
    public function documentIds(): array
    {
        $ids = [];
        foreach ($this->entries as $id => $entry) {
            if (!$entry->isFolder) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** @return SharingEntry[] newest documents from every folder */
    public function latest(int $limit = self::LATEST_LIMIT): array
    {
        $files = array_values(array_filter($this->entries, fn (SharingEntry $e) => !$e->isFolder));

        return array_slice($this->sort($files, 'newest'), 0, $limit);
    }

    /**
     * Contents of a folder (null = top level).
     * Without search/type: the direct children. With search/type: everything
     * below the folder that matches; folders are left out when a type is chosen.
     *
     * @return array{folders: SharingEntry[], files: SharingEntry[]}
     */
    public function listing(?SharingEntry $folder, array $filters): array
    {
        if (!self::isSearching($filters)) {
            $items = $this->children[$folder?->id ?? ''] ?? [];
        } else {
            $items = $this->descendants($folder?->id);
            if ($filters['q'] !== '') {
                $matches = $this->matchingIds($filters['q']);
                $items = array_filter($items, fn (SharingEntry $e) => isset($matches[$e->id]));
            }
            if ($filters['type'] !== 'all') {
                $items = array_filter($items, fn (SharingEntry $e) => !$e->isFolder && $e->kind === $filters['type']);
            }
        }

        $folders = array_values(array_filter($items, fn (SharingEntry $e) => $e->isFolder));
        $files = array_values(array_filter($items, fn (SharingEntry $e) => !$e->isFolder));

        return [
            'folders' => $this->sort($folders, $filters['sort']),
            'files' => $this->sort($files, $filters['sort']),
        ];
    }

    /** @return SharingEntry[] */
    private function descendants(?string $folderId): array
    {
        $found = [];
        $queue = $this->children[$folderId ?? ''] ?? [];
        for ($i = 0; $i < count($queue); $i++) {
            $entry = $queue[$i];
            $found[] = $entry;
            if ($entry->isFolder) {
                array_push($queue, ...($this->children[$entry->id] ?? []));
            }
        }

        return $found;
    }

    /**
     * Ids whose title contains $q, case-insensitive, with % and _ matched
     * literally (same LIKE pattern and parameter binding as the other list pages).
     *
     * @return array<string, true>
     */
    private function matchingIds(string $q): array
    {
        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $ids = Sharing::query()
            ->whereNull('deleted_at')
            ->whereRaw("title {$operator} ? escape '\\'", [getLikePattern($q)])
            ->pluck('id');

        return array_fill_keys(array_map('strval', $ids->all()), true);
    }

    /**
     * @param SharingEntry[] $items
     * @return SharingEntry[]
     */
    private function sort(array $items, string $sort): array
    {
        usort($items, function (SharingEntry $a, SharingEntry $b) use ($sort) {
            if ($sort === 'newest') {
                $byDate = self::moment($b) <=> self::moment($a);
                if ($byDate !== 0) {
                    return $byDate;
                }
            }

            return strnatcmp($a->sortKey(), $b->sortKey()) ?: strcmp($a->id, $b->id);
        });

        return $items;
    }

    private static function moment(SharingEntry $entry): float
    {
        return $entry->lastUpdate ? (float) $entry->lastUpdate->format('U.u') : 0.0;
    }
}
