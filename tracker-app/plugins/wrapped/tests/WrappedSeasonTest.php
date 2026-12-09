<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

class WrappedSeasonTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    public function test_a_year_opens_on_december_first_by_default(): void
    {
        $this->enableWrapped();
        $season = $this->app->make(WrappedSeason::class);

        $this->assertFalse($season->isOpen(2026, CarbonImmutable::parse('2026-11-30 23:59')));
        $this->assertTrue($season->isOpen(2026, CarbonImmutable::parse('2026-12-01 00:00')));
        $this->assertSame(2025, $season->latestYear(CarbonImmutable::parse('2026-11-30')));
        $this->assertSame(2026, $season->latestYear(CarbonImmutable::parse('2026-12-08')));
    }

    public function test_the_menu_features_the_year_until_the_end_of_january(): void
    {
        $this->enableWrapped();
        $season = $this->app->make(WrappedSeason::class);

        $this->assertSame(2026, $season->featuredYear(CarbonImmutable::parse('2026-12-08')));
        $this->assertSame(2026, $season->featuredYear(CarbonImmutable::parse('2027-01-31 22:00')));
        $this->assertNull($season->featuredYear(CarbonImmutable::parse('2027-02-01')));
        $this->assertNull($season->featuredYear(CarbonImmutable::parse('2027-11-30')));
    }

    public function test_settings_move_the_dates_and_bad_values_fall_back(): void
    {
        $this->enableWrapped(['opens_on' => '12-15', 'menu_until' => 'soon']);
        $season = $this->app->make(WrappedSeason::class);

        $this->assertSame('2026-12-15', $season->opensOn(2026)->toDateString());
        $this->assertSame('2027-01-31', $season->menuUntil(2026)->toDateString());
    }

    public function test_a_year_settles_a_week_after_it_ends(): void
    {
        $this->enableWrapped();
        $season = $this->app->make(WrappedSeason::class);

        $this->assertFalse($season->isSettled(2026, CarbonImmutable::parse('2027-01-07 23:00')));
        $this->assertTrue($season->isSettled(2026, CarbonImmutable::parse('2027-01-08 00:00')));
    }
}
