<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Trooper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

class WrappedPreviewTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    public function test_command_staff_preview_this_year_before_it_opens_when_turned_on(): void
    {
        $this->enableWrapped(['opens_on' => '12-25', 'preview' => true]);
        $season = $this->app->make(WrappedSeason::class);
        $now = CarbonImmutable::parse('2026-12-09 12:00');
        $moderator = Trooper::factory()->asModerator()->create();
        $staff_officer = Trooper::factory()->asStaffOfficer()->create();
        $member = Trooper::factory()->asMember()->create();

        $this->assertTrue($season->isOpen(2026, $now, $moderator));
        $this->assertTrue($season->isOpen(2026, $now, $staff_officer));
        $this->assertSame(2026, $season->featuredYear($now, $moderator));
        $this->assertFalse($season->isOpen(2027, $now, $moderator));
        $this->assertFalse($season->isOpen(2026, $now, $member));
        $this->assertFalse($season->isOpen(2026, $now));
        $this->assertSame(2025, $season->latestYear($now, $member));
    }

    public function test_no_one_previews_while_the_setting_is_off(): void
    {
        $this->enableWrapped(['opens_on' => '12-25']);
        $season = $this->app->make(WrappedSeason::class);
        $moderator = Trooper::factory()->asModerator()->create();

        $this->assertFalse(
            $season->isOpen(2026, CarbonImmutable::parse('2026-12-09 12:00'), $moderator),
        );
    }

    public function test_the_preview_pages_say_when_troopers_can_watch(): void
    {
        $this->enableWrapped(['opens_on' => '12-25', 'preview' => true]);
        $this->travelTo('2026-12-09 12:00');
        $moderator = Trooper::factory()->asModerator()->withVerifiedEmail()->create();
        $member = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $this->troop($moderator, '2026-05-01 10:00');
        $this->troop($member, '2026-05-01 10:00');

        $this->actingAs($moderator)->get(route('plugins.wrapped.index'))
            ->assertOk()
            ->assertSeeInOrder(['2026 Wrapped', 'Preview']);
        $this->actingAs($moderator)->get(route('plugins.wrapped.show', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Command Staff preview: troopers can watch this from Dec 25, 2026.')
            ->assertSee('wrapped-story-root');

        $this->actingAs($member)->get(route('plugins.wrapped.show', ['year' => 2026]))
            ->assertNotFound();
    }
}
