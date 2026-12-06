<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\EventType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetTrackerRules;

class GetTrackerRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_troop_counting_names_the_event_types_that_do_not_count(): void
    {
        EventType::query()->delete();
        EventType::factory()->create([EventType::NAME => 'Parade']);
        EventType::factory()->uncounted()->create([EventType::NAME => 'Armor Party']);

        $rules = GetTrackerRules::call(topic: 'troop_counting');

        $this->assertStringContainsString('do NOT count toward troop totals', $rules);
        $this->assertStringContainsString('Armor Party', $rules);
        $this->assertStringNotContainsString('Parade', $rules);
    }

    public function test_troop_counting_follows_the_one_troop_per_day_setting(): void
    {
        config(['tracker.count_as_one_troop_per_day' => true]);
        $this->assertStringContainsString('One troop per day is ON', GetTrackerRules::call(topic: 'troop_counting'));

        config(['tracker.count_as_one_troop_per_day' => false]);
        $this->assertStringContainsString('One troop per day is OFF', GetTrackerRules::call(topic: 'troop_counting'));
    }

    public function test_event_types_lists_active_types_with_their_rules(): void
    {
        EventType::query()->delete();
        EventType::factory()->uncounted()->withoutCostumes()->create([EventType::NAME => 'Meeting']);
        EventType::factory()->inactive()->create([EventType::NAME => 'Retired type']);

        $rules = GetTrackerRules::call(topic: 'event_types');

        $this->assertStringContainsString('Meeting: does NOT count as a troop, no costume needed.', $rules);
        $this->assertStringNotContainsString('Retired type', $rules);
    }

    public function test_sign_ups_follow_the_tentative_cutoff(): void
    {
        config(['tracker.tentative_cutoff_days' => 7]);

        $this->assertStringContainsString("Tentative can't be chosen within 7 days", GetTrackerRules::call(topic: 'sign_ups'));
    }

    public function test_every_topic_has_rules(): void
    {
        foreach (GetTrackerRules::TOPICS as $topic)
        {
            $this->assertStringStartsWith('- ', GetTrackerRules::call(topic: $topic), $topic);
        }

        $this->assertStringContainsString('Unknown topic', GetTrackerRules::call(topic: 'weather'));
    }
}
