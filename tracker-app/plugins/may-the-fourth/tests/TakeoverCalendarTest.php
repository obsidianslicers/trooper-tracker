<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\MayTheFourth\Tests;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\MayTheFourth\Enums\Takeover;
use TroopTracker\Plugins\MayTheFourth\Support\TakeoverCalendar;

class TakeoverCalendarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, ?Takeover}>
     */
    public static function moments(): array
    {
        return [
            'eastern, a second before the 4th' => ['America/New_York', '2027-05-04 03:59:59', null],
            'eastern, the 4th starts' => ['America/New_York', '2027-05-04 04:00:00', Takeover::FOURTH],
            'eastern, the 4th ends' => ['America/New_York', '2027-05-05 03:59:59', Takeover::FOURTH],
            'eastern, the 5th starts' => ['America/New_York', '2027-05-05 04:00:00', Takeover::FIFTH],
            'eastern, the 5th is over' => ['America/New_York', '2027-05-06 04:00:00', null],
            'pacific, still the 3rd' => ['America/Los_Angeles', '2027-05-04 04:00:00', null],
            'sydney, already the 5th' => ['Australia/Sydney', '2027-05-04 14:00:00', Takeover::FIFTH],
            'another year' => ['America/New_York', '2031-05-04 16:00:00', Takeover::FOURTH],
            'the 4th of another month' => ['America/New_York', '2027-06-04 16:00:00', null],
        ];
    }

    #[DataProvider('moments')]
    public function test_today_follows_the_sites_time_zone(
        string $timezone,
        string $utc,
        ?Takeover $expected,
    ): void {
        config(['tracker.calendar.timezone' => $timezone]);
        $this->travelTo(CarbonImmutable::parse($utc, 'UTC'));

        $subject = $this->app->make(TakeoverCalendar::class);

        $this->assertSame($expected, $subject->today());
    }

    public function test_a_takeover_ends_at_the_sites_midnight(): void
    {
        config(['tracker.calendar.timezone' => 'America/Chicago']);
        $this->travelTo(CarbonImmutable::parse('2027-05-04 20:00', 'UTC'));

        $subject = $this->app->make(TakeoverCalendar::class);

        $this->assertSame('2027-05-05 05:00', $subject->endsAt()->utc()->format('Y-m-d H:i'));
    }

    public function test_only_command_staff_preview_it_on_other_days(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-01 12:00', 'UTC'));
        $this->app->make(PluginManager::class)
            ->updateSettings('may-the-fourth', ['preview_fifth' => true]);
        $subject = $this->app->make(TakeoverCalendar::class);

        $moderator = Trooper::factory()->asModerator()->create();
        $staff_officer = Trooper::factory()->asStaffOfficer()->create();
        $member = Trooper::factory()->asMember()->create();

        $this->assertSame(Takeover::FIFTH, $subject->current($moderator));
        $this->assertSame(Takeover::FIFTH, $subject->current($staff_officer));
        $this->assertNull($subject->current($member));
        $this->assertNull($subject->current());
        $this->assertNull($subject->endsAt());
    }

    public function test_the_day_itself_wins_over_a_preview(): void
    {
        config(['tracker.calendar.timezone' => 'UTC']);
        $this->travelTo(CarbonImmutable::parse('2027-05-04 12:00', 'UTC'));
        $this->app->make(PluginManager::class)
            ->updateSettings('may-the-fourth', ['preview_fifth' => true]);
        $subject = $this->app->make(TakeoverCalendar::class);

        $viewer = Trooper::factory()->asModerator()->create();

        $this->assertSame(Takeover::FOURTH, $subject->current($viewer));
    }
}
