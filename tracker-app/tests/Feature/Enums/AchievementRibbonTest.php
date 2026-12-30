<?php

declare(strict_types=1);

namespace Tests\Feature\Enums;

use App\Enums\AchievementRibbon;
use App\Enums\AchievementType;
use App\Models\Organization;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AchievementRibbonTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_troop_milestone_has_its_own_name_in_every_set(): void
    {
        $troop_types = array_filter(
            AchievementType::cases(),
            fn (AchievementType $type): bool => $type->troopCount() !== null,
        );
        $clubs = array_filter(
            AchievementRibbon::cases(),
            fn (AchievementRibbon $ribbon): bool => $ribbon->isClub(),
        );
        $titles = [];

        foreach ($clubs as $subject)
        {
            foreach ($troop_types as $type)
            {
                $titles[] = $subject->title($type);
            }
        }

        $this->assertNotContains(null, $titles);
        $this->assertCount(count($clubs) * 13, array_unique($titles));
    }

    public function test_title_is_null_for_other_achievements(): void
    {
        $this->assertNull(AchievementRibbon::REBEL_LEGION->title(AchievementType::DONATED_100));
        $this->assertNull(AchievementRibbon::REBEL_LEGION->title(AchievementType::TROOPER_SHIFTS));
        $this->assertNull(AchievementRibbon::SUPPORTER->title(AchievementType::FIRST_TROOP));
    }

    public function test_only_support_ribbons_have_a_rack_name(): void
    {
        $this->assertSame('Monthly support', AchievementRibbon::SUPPORTER->rackName());
        $this->assertSame('Donations', AchievementRibbon::DONOR->rackName());
        $this->assertNull(AchievementRibbon::LEGION_501ST->rackName());
    }

    public function test_for_organization_never_gives_a_club_a_support_ribbon(): void
    {
        $club = new Organization([
            Organization::NAME => 'Another Club',
            Organization::SYNCHRONIZER => 'supporter',
        ]);

        $this->assertSame(AchievementRibbon::ALL_CLUBS, AchievementRibbon::forOrganization($club));
    }

    public function test_for_organization_gives_every_seeded_club_its_own_set(): void
    {
        $this->seed(OrganizationSeeder::class);

        $ribbons = Organization::whereNull(Organization::PARENT_ID)
            ->get()
            ->map(fn (Organization $club): string => AchievementRibbon::forOrganization($club)->value);

        $this->assertCount(7, $ribbons->unique());
        $this->assertNotContains(AchievementRibbon::ALL_CLUBS->value, $ribbons);
    }

    public function test_for_organization_goes_by_synchronizer_then_name(): void
    {
        $renamed = new Organization([
            Organization::NAME => 'The 501st',
            Organization::SYNCHRONIZER => '501st',
        ]);
        $plugin_synced = new Organization([
            Organization::NAME => 'Rebel Legion',
            Organization::SYNCHRONIZER => 'some-plugin',
        ]);

        $this->assertSame(AchievementRibbon::LEGION_501ST, AchievementRibbon::forOrganization($renamed));
        $this->assertSame(AchievementRibbon::REBEL_LEGION, AchievementRibbon::forOrganization($plugin_synced));
    }

    public function test_for_organization_shares_the_overall_set_without_a_club_or_a_set(): void
    {
        $other = new Organization([Organization::NAME => 'Another Club']);

        $this->assertSame(AchievementRibbon::ALL_CLUBS, AchievementRibbon::forOrganization(null));
        $this->assertSame(AchievementRibbon::ALL_CLUBS, AchievementRibbon::forOrganization($other));
    }
}
