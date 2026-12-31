<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\FinalFrontier\Tests;

use App\Models\Trooper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\FinalFrontier\Support\FoolsDay;

class FoolsDayTest extends TestCase
{
    use RefreshDatabase;
    use UsesFinalFrontierPlugin;

    public function test_is_active_all_of_april_first_and_no_other_day(): void
    {
        $this->enableFinalFrontier();
        $subject = $this->app->make(FoolsDay::class);

        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2027-04-01 00:00')));
        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2027-04-01 23:59')));
        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-03-31 23:59')));
        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-04-02 00:00')));
    }

    public function test_the_day_starts_and_ends_at_midnight_in_the_trackers_time_zone(): void
    {
        config(['app.timezone' => 'UTC', 'tracker.calendar.timezone' => 'America/New_York']);
        $this->enableFinalFrontier();
        $subject = $this->app->make(FoolsDay::class);

        // 02:00 UTC on April 1st is still the evening of March 31st in New York.
        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-04-01 02:00', 'UTC')));
        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2027-04-01 04:00', 'UTC')));
        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2027-04-02 03:59', 'UTC')));
        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-04-02 04:00', 'UTC')));
    }

    public function test_without_a_tracker_time_zone_it_follows_the_app_time_zone(): void
    {
        config(['app.timezone' => 'America/Los_Angeles', 'tracker.calendar.timezone' => null]);
        $this->enableFinalFrontier();
        $subject = $this->app->make(FoolsDay::class);

        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-04-01 06:59', 'UTC')));
        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2027-04-01 07:00', 'UTC')));
    }

    public function test_runs_on_the_day_the_setting_names(): void
    {
        $this->enableFinalFrontier(['day' => '12-30']);
        $subject = $this->app->make(FoolsDay::class);

        $this->assertTrue($subject->isActive(CarbonImmutable::parse('2026-12-30 12:00')));
        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2027-04-01 12:00')));
    }

    public function test_a_day_that_cannot_be_read_falls_back_to_april_first(): void
    {
        $this->enableFinalFrontier(['day' => 'someday']);
        $subject = $this->app->make(FoolsDay::class);

        $this->assertSame('2027-04-01', $subject->day(2027)->toDateString());
    }

    public function test_command_staff_preview_it_on_any_day_when_turned_on(): void
    {
        $this->enableFinalFrontier(['preview' => true]);
        $subject = $this->app->make(FoolsDay::class);
        $now = CarbonImmutable::parse('2026-12-30 12:00');

        $this->assertTrue($subject->isActive($now, Trooper::factory()->asModerator()->create()));
        $this->assertTrue($subject->isActive($now, Trooper::factory()->asStaffOfficer()->create()));
        $this->assertFalse($subject->isActive($now, Trooper::factory()->asMember()->create()));
        $this->assertFalse($subject->isActive($now));
    }

    public function test_no_one_previews_while_the_setting_is_off(): void
    {
        $this->enableFinalFrontier();
        $subject = $this->app->make(FoolsDay::class);
        $moderator = Trooper::factory()->asModerator()->create();

        $this->assertFalse($subject->isActive(CarbonImmutable::parse('2026-12-30'), $moderator));
    }

    public function test_stardate_is_the_year_and_thousandths_of_it(): void
    {
        $this->enableFinalFrontier();
        $subject = $this->app->make(FoolsDay::class);

        $this->assertSame('2027.246', $subject->stardate(CarbonImmutable::parse('2027-04-01')));
        $this->assertSame('2027.000', $subject->stardate(CarbonImmutable::parse('2027-01-01')));
    }
}
