<?php

namespace App\Services\Learning;

use Illuminate\Support\Facades\Log;

/**
 * Duration of a video material in whole seconds, read on the server from the
 * file itself (james-heinrich/getid3: mp4/mov, mkv/webm, avi, ...), so the
 * "video done" rule does not depend on what the browser reports.
 */
class VideoDuration
{
    /** Seconds, or null when the file is missing or its duration cannot be read. */
    public function seconds(?string $absolutePath): ?int
    {
        if (!$absolutePath || !is_file($absolutePath)) {
            return null;
        }

        try {
            $info = (new \getID3())->analyze($absolutePath);
        } catch (\Throwable $throwable) {
            Log::warning('Durasi video tidak terbaca.', ['info' => substr($throwable->getMessage(), 0, 80)]);

            return null;
        }

        $seconds = $info['playtime_seconds'] ?? null;

        return is_numeric($seconds) && $seconds > 0 ? (int) ceil((float) $seconds) : null;
    }

    /** Duration of a stored material (course/content/...), or null. */
    public function ofMaterial(?string $path): ?int
    {
        return $this->seconds(app(ContentFile::class)->absolutePath($path));
    }
}
