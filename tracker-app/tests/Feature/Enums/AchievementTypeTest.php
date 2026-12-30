<?php

declare(strict_types=1);

namespace Tests\Feature\Enums;

use App\Enums\AchievementRibbon;
use App\Enums\AchievementType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AchievementTypeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_value_type_returns_number_for_metric_achievements(): void
    {
        $this->assertSame('number', AchievementType::TROOPER_RANK->valueType());
        $this->assertSame('number', AchievementType::TROOPER_SHIFTS->valueType());
        $this->assertSame('number', AchievementType::VOLUNTEER_HOURS->valueType());
    }

    public function test_value_type_returns_bool_for_milestone_achievements(): void
    {
        $this->assertSame('bool', AchievementType::FIRST_TROOP->valueType());
        $this->assertSame('bool', AchievementType::TROOPED_501->valueType());
    }

    public function test_is_metric_and_is_milestone_are_consistent_for_all_cases(): void
    {
        foreach (AchievementType::cases() as $case)
        {
            $this->assertSame(!$case->isMilestone(), $case->isMetric());
        }
    }

    public function test_to_icon_and_to_title_return_non_empty_strings(): void
    {
        foreach (AchievementType::cases() as $case)
        {
            $this->assertNotSame('', trim($case->toIcon()));
            $this->assertNotSame('', trim($case->toTitle()));
        }
    }

    public function test_to_title_uses_custom_text_for_milestone_case(): void
    {
        $this->assertSame('First Muster Citation', AchievementType::FIRST_TROOP->toTitle());
    }

    public function test_to_description_names_the_award_the_way_the_club_does(): void
    {
        $this->assertSame(
            '10 Troops - Frontier Service Ribbon',
            AchievementType::TROOPED_10->toDescription(AchievementRibbon::LEGION_501ST),
        );
        $this->assertSame(
            '10 Troops - Outer Rim Relief Medal',
            AchievementType::TROOPED_10->toDescription(AchievementRibbon::REBEL_LEGION),
        );
    }

    public function test_troop_count_is_set_only_for_troop_milestones(): void
    {
        $this->assertSame(1, AchievementType::FIRST_TROOP->troopCount());
        $this->assertSame(501, AchievementType::TROOPED_501->troopCount());
        $this->assertNull(AchievementType::DONATED_100->troopCount());
        $this->assertNull(AchievementType::TROOPER_SHIFTS->troopCount());
    }

    public function test_support_milestones_have_a_ribbon_and_a_count(): void
    {
        $this->assertSame(AchievementRibbon::SUPPORTER, AchievementType::SUPPORTER_36_MONTHS->supportRibbon());
        $this->assertSame(AchievementRibbon::DONOR, AchievementType::DONATED_1000->supportRibbon());
        $this->assertNull(AchievementType::TROOPED_10->supportRibbon());
        $this->assertSame(36, AchievementType::SUPPORTER_36_MONTHS->ribbonCount());
        $this->assertSame(1000, AchievementType::DONATED_1000->ribbonCount());
        $this->assertSame(10, AchievementType::TROOPED_10->ribbonCount());
        $this->assertNull(AchievementType::TROOPED_ALL_SQUADS->ribbonCount());
    }

    public function test_milestone_label_counts_troops_months_or_dollars(): void
    {
        $this->assertSame('First Troop', AchievementType::FIRST_TROOP->milestoneLabel());
        $this->assertSame('10 Troops', AchievementType::TROOPED_10->milestoneLabel());
        $this->assertSame('60 Months', AchievementType::SUPPORTER_60_MONTHS->milestoneLabel());
        $this->assertSame('$1,000 Donated', AchievementType::DONATED_1000->milestoneLabel());
    }
}
