<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Anniversary50\Tests;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\Anniversary50\Support\AnniversaryDay;

class AnniversaryDayTest extends TestCase
{
    use RefreshDatabase;
    use UsesAnniversaryPlugin;

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function moments(): array
    {
        return [
            'a minute before, in New York' => ['America/New_York', '2027-05-25 03:59 UTC', false],
            'midnight in New York' => ['America/New_York', '2027-05-25 04:00 UTC', true],
            'last minute in New York' => ['America/New_York', '2027-05-26 03:59 UTC', true],
            'over in New York' => ['America/New_York', '2027-05-26 04:00 UTC', false],
            'already on in Sydney' => ['Australia/Sydney', '2027-05-24 14:00 UTC', true],
            'not yet on in Los Angeles' => ['America/Los_Angeles', '2027-05-25 06:59 UTC', false],
            'not another year' => ['America/New_York', '2028-05-25 16:00 UTC', false],
        ];
    }

    #[DataProvider('moments')]
    public function test_it_runs_for_the_day_in_the_sites_own_time_zone(
        string $timezone,
        string $moment,
        bool $is_on,
    ): void {
        config(['tracker.calendar.timezone' => $timezone]);
        $this->enableAnniversary();
        $this->travelTo(CarbonImmutable::parse($moment));

        $this->assertSame($is_on, $this->subject()->isOnFor());
    }

    public function test_it_ends_at_the_sites_next_midnight(): void
    {
        config(['tracker.calendar.timezone' => 'America/New_York']);
        $this->enableAnniversary();
        $this->travelTo(CarbonImmutable::parse('2027-05-25 12:00', 'America/New_York'));

        $this->assertSame(
            '2027-05-26T04:00:00+00:00',
            $this->subject()->endsAt()?->utc()->toIso8601String(),
        );
    }

    public function test_the_date_can_be_moved(): void
    {
        config(['tracker.calendar.timezone' => 'America/New_York']);
        $this->enableAnniversary(['date' => '2027-05-22']);

        $this->travelTo(CarbonImmutable::parse('2027-05-22 12:00', 'America/New_York'));
        $this->assertTrue($this->subject()->isOnFor());

        $this->travelTo(CarbonImmutable::parse('2027-05-25 12:00', 'America/New_York'));
        $this->assertFalse($this->subject()->isOnFor());
    }

    public function test_a_date_that_is_not_one_is_reported_and_the_default_used(): void
    {
        $this->enableAnniversary(['date' => '2027-02-31']);

        $this->assertFalse($this->subject()->hasValidDate());
        $this->assertSame('2027-05-25', $this->subject()->date());
    }

    public function test_only_command_staff_can_preview_it(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-03-01 12:00'));
        $moderator = Trooper::factory()->asModerator()->create();
        $member = Trooper::factory()->asMember()->create();

        $this->enableAnniversary();
        $this->assertFalse($this->subject()->isOnFor($moderator));

        $this->app->make(PluginManager::class)
            ->updateSettings('anniversary-50', ['date' => '2027-05-25', 'preview' => true]);

        $this->assertTrue($this->subject()->isOnFor($moderator));
        $this->assertFalse($this->subject()->isOnFor($member));
        $this->assertFalse($this->subject()->isOnFor());
        $this->assertNull($this->subject()->endsAt());
    }

    private function subject(): AnniversaryDay
    {
        return $this->app->make(AnniversaryDay::class);
    }
}
