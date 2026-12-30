<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\MayTheFourth\Tests;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MayTheFourthPagesTest extends TestCase
{
    use RefreshDatabase;

    private const BANNER = 'The Empire has seized this site';

    protected function setUp(): void
    {
        parent::setUp();

        config(['tracker.calendar.timezone' => 'America/New_York']);

        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('may-the-fourth');
        $plugins->load($plugins->findOrFail('may-the-fourth'));
    }

    public function test_the_fourth_takes_over_for_guests_and_troopers(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-05-04 12:00', 'America/New_York'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSeeText('May the Fourth be with you')
            ->assertSeeText('Use my own theme')
            ->assertDontSeeText(self::BANNER);

        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->get(route('events.list'))
            ->assertOk()
            ->assertSeeText('May the Fourth be with you');
    }

    public function test_the_empire_seizes_the_site_on_the_fifth(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-05-05 12:00', 'America/New_York'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSeeText(self::BANNER)
            ->assertDontSeeText('May the Fourth be with you');
    }

    public function test_other_days_get_nothing_added(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-05-06 12:00', 'America/New_York'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('takeover', false);
    }
}
