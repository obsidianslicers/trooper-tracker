<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Troopers\Queries;

use App\Enums\AchievementType;
use App\Messages\Troopers\Queries\GetTrooperAchievements;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAchievement;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetTrooperAchievementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_returns_only_milestones_within_lookback(): void
    {
        $trooper = Trooper::factory()->asMember()->create();

        $included = TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType(AchievementType::FIRST_TROOP)
            ->earnedOn(Carbon::now()->subDays(2))
            ->create();

        TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType(AchievementType::TROOPER_RANK)
            ->earnedOn(Carbon::now()->subDays(2))
            ->create();

        TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType(AchievementType::TROOPED_10)
            ->earnedOn(Carbon::now()->subDays(120))
            ->create();

        $result = (new GetTrooperAchievements(30))->handle();

        $this->assertCount(1, $result);
        $this->assertSame($included->id, $result->first()->id);
        $this->assertTrue($result->first()->relationLoaded('trooper'));
        $this->assertSame(AchievementType::FIRST_TROOP, $result->first()->type);
    }

    public function test_handle_lists_each_milestone_once_under_its_club_for_a_trooper_with_one_club(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $legion = Organization::factory()->asOrganization()->withName('501st Legion')->create();
        $this->milestone($trooper);
        $this->milestone($trooper, organization: $legion);

        $result = (new GetTrooperAchievements(30))->handle();

        $this->assertSame(
            ['501st Legion: First Troop - Combat Readiness Citation'],
            $result->pluck('display_description')->all(),
        );
    }

    public function test_handle_keeps_an_overall_milestone_the_club_has_not_reached(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $legion = Organization::factory()->asOrganization()->withName('501st Legion')->create();
        $this->milestone($trooper, organization: $legion, days_ago: 90);
        // Some of their troops had no club credited, so the overall count is ahead.
        $this->milestone($trooper, AchievementType::TROOPED_10);

        $result = (new GetTrooperAchievements(30))->handle();

        $this->assertSame(
            ['All clubs: 10 Troops - Frontier Service Ribbon'],
            $result->pluck('display_description')->all(),
        );
    }

    public function test_handle_names_the_club_for_a_trooper_with_several_clubs(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $legion = Organization::factory()->asOrganization()->withName('501st Legion')->create();
        $rebel = Organization::factory()->asOrganization()->withName('Rebel Legion')->create();
        $this->milestone($trooper);
        $this->milestone($trooper, organization: $legion);
        // Earned before the lookback: still a second club.
        $this->milestone($trooper, organization: $rebel, days_ago: 90);

        $result = (new GetTrooperAchievements(30))->handle();

        $this->assertTrue($result->first()->relationLoaded('organization'));
        $this->assertEqualsCanonicalizing([
            'All clubs: First Troop - Combat Readiness Citation',
            '501st Legion: First Troop - Combat Readiness Citation',
        ], $result->pluck('display_description')->all());
    }

    public function test_handle_orders_milestones_by_achievement_date_descending(): void
    {
        $trooper = Trooper::factory()->asMember()->create();

        TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType(AchievementType::TROOPED_25)
            ->earnedOn(Carbon::now()->subDays(9))
            ->create();

        TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType(AchievementType::TROOPED_50)
            ->earnedOn(Carbon::now()->subDays(3))
            ->create();

        $result = (new GetTrooperAchievements(30))->handle();

        $this->assertGreaterThanOrEqual(
            $result->last()->achievement_date->timestamp,
            $result->first()->achievement_date->timestamp,
        );
    }

    private function milestone(
        Trooper $trooper,
        AchievementType $type = AchievementType::FIRST_TROOP,
        ?Organization $organization = null,
        int $days_ago = 2,
    ): void {
        TrooperAchievement::factory()
            ->forTrooper($trooper)
            ->withType($type)
            ->earnedOn(Carbon::now()->subDays($days_ago))
            ->create([
                TrooperAchievement::VALUE => true,
                TrooperAchievement::ORGANIZATION_ID => $organization?->id,
            ]);
    }
}
