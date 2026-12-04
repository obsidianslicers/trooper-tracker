<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\ExactTime;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ExactTimeTest extends TestCase
{
    public function test_it_gives_the_full_date_and_time_in_the_tracker_timezone(): void
    {
        config(['tracker.calendar.timezone' => 'America/Chicago']);

        $result = ExactTime::of(CarbonImmutable::parse('2026-12-04 01:21:00', 'UTC'));

        $this->assertSame('Thursday, December 3, 2026, 7:21 PM CST', $result);
    }

    public function test_it_gives_nothing_for_no_time(): void
    {
        $this->assertNull(ExactTime::of(null));
    }
}
