<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Menu "active" state, replacing pyaesone17/active-state (unmaintained since
 * 2017) with the same results for the calls the views make:
 * Active::check($path, $deep) returns config('active.active_state') when the
 * current path matches $path (or, when $deep, anything below it) and
 * config('active.inactive_state') otherwise.
 */
class ActiveState
{
    public function check($url, $deep = false, $active = null, $inactive = null)
    {
        $active = $active ?? config('active.active_state');
        $inactive = $inactive ?? config('active.inactive_state');

        return $this->matches($url, $deep) ? $active : $inactive;
    }

    public function checkBoolean($url, $deep = false)
    {
        return $this->matches($url, $deep);
    }

    private function matches($url, $deep): bool
    {
        // Resolved per call, so a long-lived instance never checks a stale request.
        $request = app(Request::class);

        if (is_array($url)) {
            $patterns = $deep ? array_map(fn ($value) => $value.'*', $url) : $url;

            return $request->is(...$patterns);
        }

        return $deep
            ? $request->is($url) || $request->is($url.'/*')
            : $request->is($url);
    }
}
