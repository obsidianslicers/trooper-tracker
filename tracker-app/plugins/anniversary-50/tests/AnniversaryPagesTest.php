<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Anniversary50\Tests;

use App\Enums\SystemCheckStatus;
use App\Models\Trooper;
use App\Plugins\PluginSystemChecks;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnniversaryPagesTest extends TestCase
{
    use RefreshDatabase;
    use UsesAnniversaryPlugin;

    private const BADGE = '1977–2027';

    protected function setUp(): void
    {
        parent::setUp();

        config(['tracker.calendar.timezone' => 'America/New_York']);
    }

    public function test_the_day_celebrates_for_guests_and_troopers(): void
    {
        $this->enableAnniversary();
        $this->travelTo(CarbonImmutable::parse('2027-05-25 12:00', 'America/New_York'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSeeText(self::BADGE)
            ->assertSeeText('Use my own theme');

        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->get(route('events.list'))
            ->assertOk()
            ->assertSeeText(self::BADGE);
    }

    public function test_other_days_get_nothing_added(): void
    {
        $this->enableAnniversary();
        $this->travelTo(CarbonImmutable::parse('2027-05-26 12:00', 'America/New_York'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('anniversary', false);
    }

    public function test_system_check_warns_about_a_date_it_cannot_read(): void
    {
        $this->enableAnniversary(['date' => 'May 25']);

        $status = $this->app->make(PluginSystemChecks::class)->run()
            ->keyBy('label')['Celebration date']->status;

        $this->assertSame(SystemCheckStatus::WARN, $status);
    }
}
