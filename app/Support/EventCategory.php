<?php

namespace App\Support;

/**
 * Display-only helpers for the free-text event category (events.category).
 *
 * Nothing here changes stored data: the category stays free text in the form,
 * validation and database. These helpers only decide how a category is grouped
 * in the filter chips and which colour it gets on the Kalender Acara page.
 */
class EventCategory
{
    /**
     * Keyword => colour tone, checked in this order. A category gets the tone of
     * the first keyword it contains as a whole word, case-insensitive
     * ("Webinar Nasional" => webinar). Every other category is "neutral" (grey).
     */
    public const TONES = [
        'pelatihan' => 'pelatihan',
        'webinar' => 'webinar',
        'sosialisasi' => 'sosialisasi',
        'pengumuman' => 'pengumuman',
    ];

    public const NEUTRAL = 'neutral';

    /** Label of the filter chip for events without a category (old data). */
    public const EMPTY_LABEL = 'Tanpa kategori';

    /**
     * Grouping key: case and leading/trailing whitespace are ignored, so
     * "Webinar", " webinar " and "WEBINAR" end up in the same filter chip.
     */
    public static function key(?string $category): string
    {
        return mb_strtolower(trim((string) $category), 'UTF-8');
    }

    public static function tone(?string $category): string
    {
        $key = self::key($category);
        foreach (self::TONES as $keyword => $tone) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($keyword, '/').'(?![\p{L}\p{N}])/u', $key) === 1) {
                return $tone;
            }
        }

        return self::NEUTRAL;
    }

    /**
     * Filter chips built from the categories in $events (each with a "category"
     * value). The chip label is the spelling used most often in the group (the
     * first one seen on a tie), trimmed. Order: the categories that are exactly
     * one of the keywords, in TONES order, then the rest alphabetically by key,
     * then "Tanpa kategori".
     *
     * @param  iterable<array{category: ?string}>  $events
     * @return list<array{key: string, label: string, tone: string, count: int}>
     */
    public static function chips(iterable $events): array
    {
        $groups = [];
        foreach ($events as $event) {
            $label = trim((string) ($event['category'] ?? ''));
            $key = self::key($label);
            if (!isset($groups[$key])) {
                $groups[$key] = ['spellings' => [], 'count' => 0];
            }
            $groups[$key]['spellings'][$label] = ($groups[$key]['spellings'][$label] ?? 0) + 1;
            $groups[$key]['count']++;
        }

        $chips = [];
        foreach ($groups as $key => $group) {
            $key = (string) $key;
            $label = '';
            $best = 0;
            foreach ($group['spellings'] as $spelling => $count) {
                if ($count > $best) {
                    $label = (string) $spelling;
                    $best = $count;
                }
            }
            $chips[] = [
                'key' => $key,
                'label' => $key === '' ? self::EMPTY_LABEL : $label,
                'tone' => self::tone($key),
                'count' => $group['count'],
            ];
        }

        $rank = array_flip(array_values(self::TONES));
        usort($chips, function ($a, $b) use ($rank) {
            $sortKey = function ($chip) use ($rank) {
                if ($chip['key'] === '') {
                    return [2, 0, ''];
                }
                if ($chip['tone'] !== self::NEUTRAL && $chip['key'] === $chip['tone']) {
                    return [0, $rank[$chip['tone']], ''];
                }

                return [1, 0, $chip['key']];
            };

            return $sortKey($a) <=> $sortKey($b);
        });

        return $chips;
    }
}
