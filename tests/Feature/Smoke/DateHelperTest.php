<?php

namespace Tests\Feature\Smoke;

use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Carbon 3 (Laravel 12+) returns signed floats from diffIn*(); the helpers must
 * keep returning whole, positive numbers as they did with Carbon 2.
 */
class DateHelperTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_days_since_creation_are_whole_and_positive()
    {
        Carbon::setTestNow('2026-10-25 12:00:00');

        // 3.5 days ago still counts as 3: the "new" badge (<= 3) stays visible.
        $this->assertSame(3, getDiffInDays('2026-10-22 00:00:00'));
        $this->assertSame(4, getDiffInDays('2026-10-21 00:00:00'));
        $this->assertSame(2, getDiffInDays('2026-10-25 00:00:00', '2026-10-23 00:00:00'));
    }

    public function test_average_course_time_uses_whole_hours()
    {
        $this->assertSame('2:30:15', getAverageTimeCourse('2026-10-25 08:00:00', '2026-10-25 10:30:15'));
        $this->assertSame('2:30:15', getAverageTimeCourse('2026-10-25 10:30:15', '2026-10-25 08:00:00'));
    }
}
