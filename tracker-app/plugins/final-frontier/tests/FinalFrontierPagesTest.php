<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\FinalFrontier\Tests;

use App\Models\Event;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalFrontierPagesTest extends TestCase
{
    use RefreshDatabase;
    use UsesFinalFrontierPlugin;

    public function test_on_april_first_the_events_list_shows_the_log_and_joke_missions(): void
    {
        $this->enableFinalFrontier();
        $this->travelTo('2027-04-01 09:00');
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->get(route('events.list'))->assertOk();
        $slots = $response->inertiaProps('plugin_slots');

        $this->assertStringContainsString('Captain&#039;s log, stardate 2027.246.', $slots['page.top']);
        $this->assertStringContainsString('Priority away missions', $slots['page.top']);
        $this->assertStringContainsString('April Fools!', $slots['page.top']);
        $response->assertSee('final-frontier-props', false)
            ->assertSee('final-frontier-off-2027', false);
    }

    public function test_the_joke_missions_are_never_events(): void
    {
        $this->enableFinalFrontier();
        $this->travelTo('2027-04-01 09:00');
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();

        $this->actingAs($trooper)->get(route('events.list'))->assertOk();

        $this->assertSame(0, Event::query()->count());
    }

    public function test_other_pages_get_the_log_but_not_the_missions(): void
    {
        $this->enableFinalFrontier();
        $this->travelTo('2027-04-01 09:00');

        $slots = $this->get(route('auth.login'))->assertOk()->inertiaProps('plugin_slots');

        $this->assertStringContainsString('stardate 2027.246', $slots['page.top']);
        $this->assertStringNotContainsString('Priority away missions', $slots['page.top']);
    }

    public function test_the_missions_can_be_turned_off(): void
    {
        $this->enableFinalFrontier(['away_missions' => false]);
        $this->travelTo('2027-04-01 09:00');
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();

        $slots = $this->actingAs($trooper)->get(route('events.list'))
            ->assertOk()
            ->inertiaProps('plugin_slots');

        $this->assertStringContainsString('stardate', $slots['page.top']);
        $this->assertStringNotContainsString('Priority away missions', $slots['page.top']);
    }

    public function test_words_are_sent_to_the_page_unless_turned_off(): void
    {
        $this->enableFinalFrontier();
        $this->travelTo('2027-04-01 09:00');

        $this->get(route('auth.login'))->assertSee('Away Missions');

        $this->enableFinalFrontier(['swap_words' => false]);

        $this->get(route('auth.login'))
            ->assertSee('final-frontier-props', false)
            ->assertDontSee('Away Missions');
    }

    public function test_nothing_shows_on_other_days(): void
    {
        $this->enableFinalFrontier();
        $this->travelTo('2027-04-02 09:00');
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->get(route('events.list'))->assertOk();

        $this->assertStringNotContainsString(
            'stardate',
            $response->inertiaProps('plugin_slots')['page.top'] ?? '',
        );
        $response->assertDontSee('final-frontier-props', false);
    }
}
