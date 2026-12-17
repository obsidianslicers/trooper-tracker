<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Trooper;
use App\Plugins\PluginSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Messages\Commands\GenerateTrooperWrapped;

class WrappedPagesTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableWrapped();
        $this->trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create([
            Trooper::DISPLAY_NAME => 'TK Ace',
        ]);
    }

    public function test_lists_every_year_with_troops_up_to_the_open_one(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->troop($this->trooper, '2024-05-01 10:00');
        $this->troop($this->trooper, '2026-05-01 10:00');
        $this->troop($this->trooper, '2026-06-01 10:00');

        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertOk()
            ->assertSeeInOrder(['2026 Wrapped', '2 troops', '2024 Wrapped', '1 troop'])
            ->assertDontSee('2025 Wrapped');
    }

    public function test_this_year_stays_hidden_until_it_opens(): void
    {
        $this->travelTo('2026-11-20 12:00');
        $this->troop($this->trooper, '2026-05-01 10:00');

        $this->actingAs($this->trooper)
            ->get(route('plugins.wrapped.show', ['year' => 2026]))
            ->assertNotFound();
        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertOk()
            ->assertDontSee('2026 Wrapped');
    }

    public function test_plays_the_story_with_translated_text(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $parade = ['event' => ['name' => 'Fourth of July Parade']];
        $this->troop($this->trooper, '2026-07-04 10:00', $parade);

        $response = $this->actingAs($this->trooper)
            ->get(route('plugins.wrapped.show', ['year' => 2026]))
            ->assertOk();

        $player = $this->player($response->getContent());
        $this->assertSame('TK Ace', $player['story']['trooper_name']);
        $this->assertSame(1, $player['story']['troops']);
        $this->assertSame('Jul', $player['story']['months'][6]['label']);
        $this->assertSame('July', $player['story']['busiest_month']['label']);
        $this->assertSame('Fourth of July Parade', $player['story']['first_troop']['event']);
        $this->assertSame('Happy holidays', $player['messages']['Happy holidays']);
        $this->assertSame(route('plugins.wrapped.index'), $player['close_url']);
        $this->assertNull($player['music_url']);
    }

    public function test_a_year_without_troops_says_so(): void
    {
        $this->travelTo('2026-12-08 12:00');

        $this->actingAs($this->trooper)->get(route('plugins.wrapped.show', ['year' => 2025]))
            ->assertOk()
            ->assertSee("There's no Wrapped for you in 2025")
            ->assertDontSee('wrapped-story-root');
    }

    public function test_the_menu_links_the_open_year_in_season_only(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertSee(route('plugins.wrapped.show', ['year' => 2026]), false);

        $this->travelTo('2027-03-01 12:00');
        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertDontSee('2027 Wrapped')
            ->assertDontSee(route('plugins.wrapped.show', ['year' => 2026]), false);
    }

    public function test_the_corner_button_replays_a_wrapped_the_trooper_has_in_season(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->actingAs($this->trooper);
        $this->assertStringNotContainsString('wrapped-replay', $this->pageBottom());

        $this->troop($this->trooper, '2026-05-01 10:00');
        GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);
        $this->assertStringContainsString(
            route('plugins.wrapped.show', ['year' => 2026]),
            $this->pageBottom(),
        );

        $this->travelTo('2027-03-01 12:00');
        $this->assertStringNotContainsString('wrapped-replay', $this->pageBottom());
    }

    public function test_the_story_loads_as_json_to_play_over_the_page(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->troop($this->trooper, '2026-07-04 10:00');

        $this->actingAs($this->trooper)
            ->getJson(route('plugins.wrapped.story', ['year' => 2026]))
            ->assertOk()
            ->assertJsonPath('story.trooper_name', 'TK Ace')
            ->assertJsonPath('story.troops', 1)
            ->assertJsonPath('messages.Happy holidays', 'Happy holidays');
        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertSee('data-wrapped-story="'.route('plugins.wrapped.story', ['year' => 2026]), false);
    }

    public function test_the_menu_item_sits_left_of_events(): void
    {
        $this->travelTo('2026-12-08 12:00');

        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertSeeInOrder(['navbar-search', 'navbar-links', 'wrapped-nav', '2026 Wrapped', 'Events'], false);
    }

    public function test_phones_see_the_menu_item_beside_the_menu_button(): void
    {
        $this->travelTo('2026-12-08 12:00');

        $this->actingAs($this->trooper)->get(route('plugins.wrapped.index'))
            ->assertSeeInOrder([
                'navbar-brand',
                'd-lg-none',
                'class="nav-item wrapped-nav"',
                '2026 Wrapped',
                'navbar-toggler',
                'class="nav-item wrapped-nav d-none d-lg-flex"',
            ], false);
    }

    public function test_no_link_shows_until_the_trooper_finishes_account_setup(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->troop($this->trooper, '2026-05-01 10:00');
        GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);
        $this->trooper->update([Trooper::SETUP_COMPLETED_AT => null]);

        $this->actingAs($this->trooper)->get(route('account.setup'))
            ->assertOk()
            ->assertDontSee('wrapped-nav', false);
        $this->assertStringNotContainsString('wrapped-replay', $this->pageBottom());
    }

    public function test_the_story_json_waits_for_the_year_and_needs_troops(): void
    {
        $this->travelTo('2026-11-20 12:00');
        $this->troop($this->trooper, '2026-05-01 10:00');

        $this->actingAs($this->trooper)
            ->getJson(route('plugins.wrapped.story', ['year' => 2026]))
            ->assertNotFound();
        $this->actingAs($this->trooper)
            ->getJson(route('plugins.wrapped.story', ['year' => 2025]))
            ->assertNotFound();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('plugins.wrapped.index'))->assertRedirect();
    }

    private function pageBottom(): string
    {
        return app(PluginSlots::class)->renderPage('page.bottom', [], 'home');
    }

    /**
     * @return array<string, mixed>
     */
    private function player(string $html): array
    {
        preg_match('/id="wrapped-story-root"\s+data-props="([^"]+)"/', $html, $match);

        return json_decode(html_entity_decode($match[1]), true);
    }
}
