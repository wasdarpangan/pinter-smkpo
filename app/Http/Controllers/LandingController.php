<?php

namespace App\Http\Controllers;

use App\Services\Landing\LandingStatistics;
use App\Services\Privacy\PendingRegistrationPurger;
use App\Services\Storage\DeletedFilePurger;
use Illuminate\Support\Carbon;

/**
 * Public landing page at "/". Visitors see what the application offers and the
 * Masuk/Daftar buttons; a logged-in user stays on the page and gets a
 * "Ke Dashboard" button instead. Login itself lives at /login.
 */
class LandingController extends Controller
{
    public function index(LandingStatistics $landingStatistics)
    {
        // The daily purge of unfinished registrations piggybacks on page visits
        // (there is no cron). "/" used to be the login page, so keep triggering it here.
        app(PendingRegistrationPurger::class)->scheduleDailyPurge();
        app(DeletedFilePurger::class)->scheduleDailyPurge();

        $statistics = $landingStatistics->get();

        return view('landing.index', [
            'isLoggedIn' => session()->has('id'),
            'statistics' => $statistics,
            'featuredCourses' => $statistics['featured_courses'] ?? [],
            'updatedAt' => $this->updatedAtLabel($statistics),
        ]);
    }

    /** "04 Nov 2026, 13.00 WIB": when the shown figures were read, not when the page was rendered. */
    private function updatedAtLabel(?array $statistics): ?string
    {
        if (empty($statistics['generated_at'])) {
            return null;
        }

        try {
            return Carbon::parse($statistics['generated_at'])
                ->setTimezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d M Y, H.i').' WIB';
        } catch (\Throwable $throwable) {
            return null;
        }
    }
}
