<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Models\CourseUserContent;
use App\Services\Learning\VideoDuration;
use Illuminate\Console\Command;

/**
 * Reads the duration of video materials uploaded before durations were stored
 * and copies it to the participants' rows, so the "video done" time rule also
 * applies to them. Only empty durations are filled; safe to run again.
 */
class FillVideoDurations extends Command
{
    protected $signature = 'content:video-duration';

    protected $description = 'Isi durasi materi video lama (dibaca dari file) untuk aturan video selesai';

    public function handle(VideoDuration $durations): int
    {
        $filled = 0;
        $unreadable = 0;
        Content::where('type', 'video')->whereNull('duration_video')->orderBy('created_at')
            ->each(function (Content $content) use ($durations, &$filled, &$unreadable) {
                $seconds = $durations->ofMaterial($content->file);
                if (!$seconds) {
                    $this->warn('Durasi tidak terbaca: '.$content->title.' ('.$content->id.')');
                    $unreadable++;
                    return;
                }
                $content->duration_video = $seconds;
                $content->save();
                $filled++;
            });

        // Participants' copies of every video whose duration is known.
        $copied = 0;
        Content::where('type', 'video')->whereNotNull('duration_video')
            ->each(function (Content $content) use (&$copied) {
                $copied += CourseUserContent::where('content_id', $content->id)->whereNull('duration_video')
                    ->update(['duration_video' => $content->duration_video]);
            });

        $this->info("Durasi diisi: {$filled}, tidak terbaca: {$unreadable}, salinan peserta diperbarui: {$copied}.");

        return self::SUCCESS;
    }
}
