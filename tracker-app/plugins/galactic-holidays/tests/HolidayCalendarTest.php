<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Tests;

use App\Models\Trooper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\GalacticHolidays\Enums\Holiday;
use TroopTracker\Plugins\GalacticHolidays\Support\HolidayCalendar;

class HolidayCalendarTest extends TestCase
{
    use RefreshDatabase;
    use UsesGalacticHolidays;

    /**
     * @return array<string, array{string, string, ?Holiday}>
     */
    public static function moments(): array
    {
        $eastern = 'America/New_York';

        return [
            'april fools' => [$eastern, '2027-04-01 16:00:00', Holiday::APRIL_FOOLS],
            '501st day' => [$eastern, '2027-05-01 16:00:00', Holiday::LEGION],
            'a second before the 4th' => [$eastern, '2027-05-04 03:59:59', null],
            'the 4th starts' => [$eastern, '2027-05-04 04:00:00', Holiday::FOURTH],
            'the 4th ends' => [$eastern, '2027-05-05 03:59:59', Holiday::FOURTH],
            'the 5th starts' => [$eastern, '2027-05-05 04:00:00', Holiday::FIFTH],
            'the 5th is over' => [$eastern, '2027-05-06 04:00:00', null],
            'the 50th' => [$eastern, '2027-05-25 16:00:00', Holiday::ANNIVERSARY],
            'not the 51st' => [$eastern, '2028-05-25 16:00:00', null],
            'life day, in winter time' => [$eastern, '2027-11-17 05:00:00', Holiday::LIFE_DAY],
            'pacific, still the 3rd' => ['America/Los_Angeles', '2027-05-04 04:00:00', null],
            'sydney, already the 5th' => ['Australia/Sydney', '2027-05-04 14:00:00', Holiday::FIFTH],
            'another year' => [$eastern, '2031-05-04 16:00:00', Holiday::FOURTH],
            'the 4th of another month' => [$eastern, '2027-06-04 16:00:00', null],
        ];
    }

    #[DataProvider('moments')]
    public function test_today_follows_the_sites_time_zone(
        string $timezone,
        string $utc,
        ?Holiday $expected,
    ): void {
        config(['tracker.calendar.timezone' => $timezone]);
        $this->travelTo(CarbonImmutable::parse($utc, 'UTC'));

        $this->assertSame($expected, $this->subject()->today());
    }

    public function test_without_a_tracker_time_zone_it_follows_the_app_time_zone(): void
    {
        config(['app.timezone' => 'America/Los_Angeles', 'tracker.calendar.timezone' => null]);

        $this->travelTo(CarbonImmutable::parse('2027-05-04 06:59', 'UTC'));
        $this->assertNull($this->subject()->today());

        $this->travelTo(CarbonImmutable::parse('2027-05-04 07:00', 'UTC'));
        $this->assertSame(Holiday::FOURTH, $this->subject()->today());
    }

    public function test_a_holiday_ends_at_the_sites_midnight(): void
    {
        $this->travelToSiteTime('2027-05-04 15:00', 'America/Chicago');

        $this->assertSame(
            '2027-05-05 05:00',
            $this->subject()->endsAt()?->utc()->format('Y-m-d H:i'),
        );
    }

    public function test_each_holiday_has_its_own_switch(): void
    {
        $dates = [
            'april_fools' => '2027-04-01',
            'legion' => '2027-05-01',
            'fourth' => '2027-05-04',
            'fifth' => '2027-05-05',
            'anniversary' => '2027-05-25',
            'life_day' => '2027-11-17',
        ];

        foreach (Holiday::cases() as $off)
        {
            $this->enableHolidays([$off->value => false] + array_fill_keys(array_keys($dates), true));

            foreach ($dates as $value => $date)
            {
                $this->travelToSiteTime("{$date} 12:00");
                $expected = $value === $off->value ? null : Holiday::from($value);

                $this->assertSame($expected, $this->subject()->today(), "{$off->value} off, {$value}");
            }
        }
    }

    public function test_april_fools_and_the_anniversary_can_move(): void
    {
        $this->enableHolidays(['april_fools_date' => '4-2', 'anniversary_date' => '2027-05-22']);

        $this->travelToSiteTime('2027-04-02 12:00');
        $this->assertSame(Holiday::APRIL_FOOLS, $this->subject()->today());

        $this->travelToSiteTime('2027-05-22 12:00');
        $this->assertSame(Holiday::ANNIVERSARY, $this->subject()->today());

        $this->travelToSiteTime('2027-05-25 12:00');
        $this->assertNull($this->subject()->today());
    }

    public function test_a_date_that_is_not_one_is_reported_and_the_default_used(): void
    {
        $this->enableHolidays(['april_fools_date' => 'someday', 'anniversary_date' => '2027-02-31']);

        $this->assertFalse($this->subject()->hasValidDates());
        $this->assertSame('04-01', $this->subject()->dateOf(Holiday::APRIL_FOOLS));
        $this->assertSame('2027-05-25', $this->subject()->dateOf(Holiday::ANNIVERSARY));
    }

    public function test_only_system_owners_preview_it_even_while_switched_off(): void
    {
        $this->travelToSiteTime('2027-02-01 12:00');
        $this->enableHolidays(['life_day' => false, 'life_day_preview' => true]);
        $subject = $this->subject();

        $system_owner = Trooper::factory()->asSystemOwner()->create();
        $staff_officer = Trooper::factory()->asStaffOfficer()->create();
        $moderator = Trooper::factory()->asModerator()->create();
        $member = Trooper::factory()->asMember()->create();

        $this->assertSame(Holiday::LIFE_DAY, $subject->current($system_owner));
        $this->assertNull($subject->current($staff_officer));
        $this->assertNull($subject->current($moderator));
        $this->assertNull($subject->current($member));
        $this->assertNull($subject->current());
        $this->assertNull($subject->endsAt());
    }

    public function test_the_day_itself_wins_over_a_preview(): void
    {
        $this->travelToSiteTime('2027-05-04 12:00');
        $this->enableHolidays(['fifth_preview' => true]);

        $viewer = Trooper::factory()->asSystemOwner()->create();

        $this->assertSame(Holiday::FOURTH, $this->subject()->current($viewer));
    }

    private function subject(): HolidayCalendar
    {
        return $this->app->make(HolidayCalendar::class);
    }
}
