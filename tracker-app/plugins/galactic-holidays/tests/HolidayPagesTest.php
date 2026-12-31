<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Tests;

use App\Enums\SystemCheckStatus;
use App\Models\Trooper;
use App\Plugins\PluginSystemChecks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HolidayPagesTest extends TestCase
{
    use RefreshDatabase;
    use UsesGalacticHolidays;

    private const BANNER = 'The Empire has seized this site';

    /**
     * @return array<string, array{string, string}>
     */
    public static function days(): array
    {
        return [
            'april fools' => ['2027-04-01', 'Beaming aboard'],
            '501st day' => ['2027-05-01', 'Happy 501st Day'],
            'the fourth' => ['2027-05-04', 'May the Fourth be with you'],
            'the fifth' => ['2027-05-05', 'Transmission seized by the Empire'],
            'the 50th' => ['2027-05-25', '1977–2027'],
            'life day' => ['2027-11-17', 'Happy Life Day'],
        ];
    }

    #[DataProvider('days')]
    public function test_each_day_takes_over_for_guests_and_troopers(string $date, string $greeting): void
    {
        $this->enableHolidays();
        $this->travelToSiteTime("{$date} 12:00");

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSeeText($greeting)
            ->assertSeeText('Use my own theme');

        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->get(route('events.list'))
            ->assertOk()
            ->assertSeeText($greeting);
    }

    public function test_only_the_fifth_has_the_empires_banner(): void
    {
        $this->enableHolidays();

        $this->travelToSiteTime('2027-05-05 12:00');
        $this->get(route('auth.login'))->assertOk()->assertSeeText(self::BANNER);

        $this->travelToSiteTime('2027-05-04 12:00');
        $this->get(route('auth.login'))->assertOk()->assertDontSeeText(self::BANNER);
    }

    public function test_the_badge_shows_only_on_the_anniversary(): void
    {
        $this->enableHolidays();

        $this->travelToSiteTime('2027-05-25 12:00');
        $this->get(route('auth.login'))->assertOk()->assertSee('title="50 years of Star Wars"', false);

        $this->travelToSiteTime('2027-11-17 12:00');
        $this->get(route('auth.login'))->assertOk()->assertDontSee('50 years of Star Wars');
    }

    public function test_other_days_get_nothing_added(): void
    {
        $this->enableHolidays();
        $this->travelToSiteTime('2027-05-06 12:00');

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('takeover', false)
            ->assertDontSee('galactic-holidays', false);
    }

    public function test_system_check_warns_about_a_date_it_cannot_read(): void
    {
        $this->enableHolidays(['anniversary_date' => 'May 25']);

        $status = $this->app->make(PluginSystemChecks::class)->run()
            ->keyBy('label')['Holiday dates']->status;

        $this->assertSame(SystemCheckStatus::WARN, $status);
    }
}
