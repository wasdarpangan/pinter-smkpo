<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Models\CourseUserContent;
use App\Services\Learning\IframeLink;
use Illuminate\Console\Command;

/**
 * Lists "iframe" materials whose link does not meet the current rule (https,
 * allowed host). Read only: such materials are no longer loaded on the learning
 * page and must be fixed by an admin in Master Data > Pelatihan > Materi.
 */
class CheckIframeLinks extends Command
{
    protected $signature = 'content:check-iframe-links';

    protected $description = 'Laporkan materi iframe dengan link yang tidak valid (bukan https / host tidak diizinkan)';

    public function handle(): int
    {
        $invalid = 0;
        Content::where('type', 'iframe')->whereNull('deleted_at')->orderBy('created_at')
            ->each(function (Content $content) use (&$invalid) {
                $problem = IframeLink::problem($content->link);
                if ($problem !== null) {
                    $invalid++;
                    $this->warn('Materi "'.$content->title.'" ('.$content->id.', pelatihan '.$content->course_id.'): '.$problem);
                }
            });

        // Participants' copies whose master material is gone or was changed differently.
        $copies = CourseUserContent::where('type', 'iframe')->whereNull('deleted_at')->select(['id', 'link'])->cursor()
            ->filter(fn ($copy) => !IframeLink::isAllowed($copy->link))
            ->count();

        if ($invalid === 0 && $copies === 0) {
            $this->info('Semua link materi iframe valid.');
        } else {
            $this->info("Materi tidak valid: {$invalid}, salinan peserta tidak valid: {$copies}. Perbaiki link di Master Data > Pelatihan > Materi (salinan peserta ikut diperbarui).");
        }

        return self::SUCCESS;
    }
}
