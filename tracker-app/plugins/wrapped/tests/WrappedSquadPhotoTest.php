<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Trooper;
use App\Models\TrooperCostume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WrappedSquadPhotoTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableWrapped();
        $this->travelTo('2026-12-08 12:00');
        $this->trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $wingmate = Trooper::factory()->asMember()->create([Trooper::DISPLAY_NAME => 'Wingmate']);
        $other = Trooper::factory()->asMember()->create([Trooper::DISPLAY_NAME => 'Other']);
        $first = $this->troop($this->trooper, '2026-04-01 10:00');
        $second = $this->troop($this->trooper, '2026-05-01 10:00');
        $this->attend($wingmate, $first->event_shift);
        $this->attend($wingmate, $second->event_shift);
        $this->attend($other, $second->event_shift);
        TrooperCostume::factory()->forTrooper($wingmate)->create([
            TrooperCostume::IMAGE_URL_SM => 'https://club.test/wingmate.jpg',
        ]);
    }

    public function test_the_story_points_squad_photos_at_this_site(): void
    {
        $story = $this->actingAs($this->trooper)
            ->getJson(route('plugins.wrapped.story', ['year' => 2026]))
            ->assertOk()
            ->json('story.squad');

        $this->assertSame('/plugins/wrapped/2026/squad/0/photo', $story[0]['photo']);
        $this->assertNull($story[1]['photo']);
    }

    public function test_hands_out_the_club_photo_and_keeps_it(): void
    {
        Http::fake(['club.test/*' => Http::response('jpeg bytes', 200, ['Content-Type' => 'image/jpeg'])]);

        foreach ([1, 2] as $visit)
        {
            $this->actingAs($this->trooper)
                ->get(route('plugins.wrapped.squad.photo', ['year' => 2026, 'member' => 0]))
                ->assertOk()
                ->assertHeader('Content-Type', 'image/jpeg')
                ->assertContent('jpeg bytes');
        }

        Http::assertSentCount(1);
    }

    public function test_a_member_without_a_photo_or_out_of_the_squad_is_not_found(): void
    {
        Http::fake();

        foreach ([1, 7] as $member)
        {
            $this->actingAs($this->trooper)
                ->get(route('plugins.wrapped.squad.photo', ['year' => 2026, 'member' => $member]))
                ->assertNotFound();
        }

        Http::assertNothingSent();
    }

    public function test_something_that_is_not_a_picture_is_not_handed_out(): void
    {
        Http::fake(['club.test/*' => Http::response('<html>', 200, ['Content-Type' => 'text/html'])]);

        $this->actingAs($this->trooper)
            ->get(route('plugins.wrapped.squad.photo', ['year' => 2026, 'member' => 0]))
            ->assertNotFound();
    }

    public function test_a_closed_year_is_not_found(): void
    {
        Http::fake();

        $this->actingAs($this->trooper)
            ->get(route('plugins.wrapped.squad.photo', ['year' => 2027, 'member' => 0]))
            ->assertNotFound();
    }
}
