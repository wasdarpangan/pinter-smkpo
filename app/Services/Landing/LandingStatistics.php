<?php

namespace App\Services\Landing;

use App\Services\Settings\AppSettingCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Public figures and course highlights shown on the landing page.
 *
 * - Only aggregate numbers and public course fields leave this class; no
 *   participant data, question text, answers or answer keys.
 * - Cached for 5 minutes in the same Redis as the settings cache (Upstash
 *   first, then local Redis, see AppSettingCache). The settings keep that
 *   cache's 60 minute default; these figures ask for a shorter one of their own,
 *   because they follow data an admin changes during the day.
 * - When no Redis answers, or Redis refuses to store them, the figures are
 *   kept for 5 minutes in the local file cache instead. That entry is checked first, so while Redis is down
 *   only one request per 5 minutes waits for the Redis ping timeouts and
 *   queries the database.
 * - Publishing or unpublishing a course calls forget(), so the landing page
 *   does not wait out the TTL for a change the admin just made. The TTL still
 *   matters for figures that change without any admin action, such as the
 *   number of active participants after someone registers.
 * - A failed database read is never cached: the page shows "Belum tersedia"
 *   and the next request tries again.
 */
class LandingStatistics
{
    /** Cache entry name; bump the suffix when the payload shape changes. */
    public const CACHE_NAME = 'landing_statistics_v1';

    /** Local cache key used only while Redis is unavailable (store: config cache.landing_fallback_store). */
    public const FALLBACK_KEY = 'landing:statistics:v1';

    /** Seconds the local fallback entry lives (5 minutes). */
    public const FALLBACK_TTL = 300;

    /** Seconds the Redis entry lives. Shorter than AppSettingCache::TTL on purpose. */
    public const CACHE_TTL = 300;

    /** Number of course cards on the landing page. */
    public const FEATURED_COURSE_LIMIT = 6;

    /** Maximum length of a course summary on a card. */
    private const SUMMARY_LENGTH = 140;

    /** @var AppSettingCache */
    private $cache;

    public function __construct(AppSettingCache $cache)
    {
        $this->cache = $cache;
    }

    /**
     * Statistics and featured courses for the landing page, or null when they
     * cannot be read right now.
     *
     * @return array{active_participants:int, published_courses:int, question_banks:int, featured_courses:array, generated_at:string}|null
     */
    public function get(): ?array
    {
        $fallback = $this->readFallback();
        if ($this->isValidPayload($fallback)) {
            return $fallback;
        }

        $cached = $this->cache->get(self::CACHE_NAME);
        if ($this->isValidPayload($cached)) {
            return $cached;
        }

        try {
            $fresh = $this->readFromDatabase();
        } catch (\Throwable $throwable) {
            Log::warning('Statistik landing page gagal dibaca dari database.', [
                'info' => substr($throwable->getMessage(), 0, 120),
            ]);

            return null;
        }

        // Redis may answer PING yet refuse writes (out of memory, disk full):
        // whenever the figures did not reach Redis, keep them locally instead.
        if (!$this->cache->put(self::CACHE_NAME, $fresh, self::CACHE_TTL)) {
            $this->writeFallback($fresh);
        }

        return $fresh;
    }

    /**
     * Drop the cached figures so the next visitor reads the database.
     *
     * Both entries have to go: get() checks the local fallback before Redis, so
     * clearing Redis alone would leave the landing page showing the old numbers
     * for up to FALLBACK_TTL. Never lets an exception reach the caller - the
     * admin action that triggered this (publish) has already succeeded, and a
     * cache that could not be cleared only means the page waits out its TTL.
     */
    public function forget(): void
    {
        try {
            $this->fallbackStore()->forget(self::FALLBACK_KEY);
        } catch (\Throwable $throwable) {
            $this->logFallbackFailure('forget', $throwable);
        }

        try {
            $this->cache->forget([self::CACHE_NAME]);
        } catch (\Throwable $throwable) {
            Log::warning('Cache statistik landing page gagal dibersihkan.', [
                'info' => substr($throwable->getMessage(), 0, 80),
            ]);
        }
    }

    private function readFallback(): ?array
    {
        try {
            $value = $this->fallbackStore()->get(self::FALLBACK_KEY);
        } catch (\Throwable $throwable) {
            $this->logFallbackFailure('get', $throwable);

            return null;
        }

        return is_array($value) ? $value : null;
    }

    private function writeFallback(array $statistics): void
    {
        try {
            $this->fallbackStore()->put(self::FALLBACK_KEY, $statistics, self::FALLBACK_TTL);
        } catch (\Throwable $throwable) {
            $this->logFallbackFailure('put', $throwable);
        }
    }

    private function fallbackStore()
    {
        return Cache::store((string) config('cache.landing_fallback_store', 'file'));
    }

    private function logFallbackFailure(string $command, \Throwable $throwable): void
    {
        Log::warning('Cache lokal statistik landing page gagal.', [
            'command' => $command,
            'info' => substr($throwable->getMessage(), 0, 80),
        ]);
    }

    private function readFromDatabase(): array
    {
        return [
            'active_participants' => $this->countActiveParticipants(),
            'published_courses' => $this->publishedCourses()->count(),
            'question_banks' => $this->countQuestionBanks(),
            'featured_courses' => $this->featuredCourses(),
            // Moment the figures were read, shown as "Diperbarui" on the page.
            'generated_at' => Carbon::now()->toIso8601String(),
        ];
    }

    /** Participant accounts that are active and not deleted (not "currently online"). */
    private function countActiveParticipants(): int
    {
        return DB::table('users')
            ->where('role', 'Peserta')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->count();
    }

    /** Same rule as the course catalog: published, not deleted, main courses only. */
    private function publishedCourses()
    {
        return DB::table('courses as c')
            ->whereNull('c.deleted_at')
            ->whereNull('c.course_id')
            ->whereNotNull('c.published_at');
    }

    /**
     * Question banks in use: published main courses and the sub courses of a
     * published main course (both not deleted) that hold at least one active
     * question. One bank per course row, the same way the admin menu shows them.
     */
    private function countQuestionBanks(): int
    {
        return (int) DB::table('questions as q')
            ->join('courses as c', 'c.id', '=', 'q.course_id')
            ->leftJoin('courses as parent', 'parent.id', '=', 'c.course_id')
            ->whereNull('q.deleted_at')
            ->whereNull('c.deleted_at')
            ->where(function ($query) {
                $query->where(function ($mainCourse) {
                    $mainCourse->whereNull('c.course_id')->whereNotNull('c.published_at');
                })->orWhere(function ($subCourse) {
                    $subCourse->whereNotNull('parent.id')
                        ->whereNull('parent.deleted_at')
                        ->whereNotNull('parent.published_at');
                });
            })
            ->distinct()
            ->count('q.course_id');
    }

    /** Public fields of the first published courses, in catalog order. */
    private function featuredCourses(): array
    {
        return $this->publishedCourses()
            ->leftJoin('references as r', 'r.id', '=', 'c.category_id')
            ->orderBy('c.order')
            ->limit(self::FEATURED_COURSE_LIMIT)
            ->get(['c.title', 'c.description', 'c.image', 'c.lesson_hours', 'r.label as category'])
            ->map(function ($course) {
                return [
                    'title' => (string) $course->title,
                    'summary' => $this->plainSummary($course->description),
                    'image' => $course->image ? (string) $course->image : null,
                    'category' => $course->category ? (string) $course->category : null,
                    'lesson_hours' => $course->lesson_hours ? (int) $course->lesson_hours : null,
                ];
            })
            ->all();
    }

    /** Course descriptions are rich text; the card only needs a short plain sentence. */
    private function plainSummary($description): string
    {
        $text = html_entity_decode(strip_tags((string) $description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, self::SUMMARY_LENGTH);
    }

    /** Guards against an old or damaged cache entry. */
    private function isValidPayload($payload): bool
    {
        if (!is_array($payload)) {
            return false;
        }

        foreach (['active_participants', 'published_courses', 'question_banks', 'featured_courses', 'generated_at'] as $key) {
            if (!array_key_exists($key, $payload)) {
                return false;
            }
        }

        return is_array($payload['featured_courses']);
    }
}
