<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\ServiceRecords\Resources\Record;

use App\Enums\AchievementType;
use App\Messages\ServiceRecords\Resources\Record\ServiceSummaryResource;
use App\Messages\Troopers\Queries\GetTrooperServiceRecord;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSummaryResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_troop_milestones_become_one_rack_per_club(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $rebel = Organization::factory()->asOrganization()->withName('Rebel Legion')->create();
        $mercs = Organization::factory()->asOrganization()->withName('Mandalorian Mercs')->create();
        $this->earn($trooper, AchievementType::TROOPED_10);
        $this->earn($trooper, AchievementType::TROOPED_10, $rebel);
        $this->earn($trooper, AchievementType::FIRST_TROOP, $rebel);
        $this->earn($trooper, AchievementType::FIRST_TROOP, $mercs);
        $this->earn($trooper, AchievementType::DONATED_100);

        $result = $this->summary($trooper);

        $this->assertSame(['All clubs', 'Mandalorian Mercs', 'Rebel Legion'], array_column($result['ribbon_racks'], 'club'));
        $this->assertSame([
            'club' => 'Rebel Legion',
            'ribbon' => 'rebel-legion',
            'awards' => [
                ['troops' => 1, 'milestone' => 'First Troop', 'title' => 'Vanguard Initiation Ribbon'],
                ['troops' => 10, 'milestone' => '10 Troops', 'title' => 'Outer Rim Relief Medal'],
            ],
        ], $result['ribbon_racks'][2]);
        $this->assertSame(
            ['$100 Donated - Quartermaster\'s Commendation'],
            array_column($result['milestones'], 'description'),
        );
    }

    public function test_a_deleted_club_keeps_its_own_rack(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $rebel = Organization::factory()->asOrganization()->withName('Rebel Legion')->create();
        $mercs = Organization::factory()->asOrganization()->withName('Mandalorian Mercs')->create();

        foreach ([null, $rebel, $mercs] as $club)
        {
            $this->earn($trooper, AchievementType::FIRST_TROOP, $club);
        }
        $rebel->delete();

        $this->assertSame(
            ['All clubs', 'Mandalorian Mercs', 'Rebel Legion'],
            array_column($this->summary($trooper)['ribbon_racks'], 'club'),
        );
    }

    private function earn(Trooper $trooper, AchievementType $type, ?Organization $club = null): void
    {
        $factory = TrooperAchievement::factory()->forTrooper($trooper)->withType($type);

        ($club === null ? $factory : $factory->forOrganization($club))
            ->create([TrooperAchievement::VALUE => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Trooper $trooper): array
    {
        $record = GetTrooperServiceRecord::call(trooper_id: $trooper->id);
        $subject = new ServiceSummaryResource(
            $record['trooper'],
            $record['service_summary'],
            $record['club_troop_counts'],
            false,
        );

        return $subject->resolve();
    }
}
