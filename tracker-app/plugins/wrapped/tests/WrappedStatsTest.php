<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Enums\EventTrooperStatus;
use App\Models\Costume;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventType;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAchievement;
use App\Models\TrooperCostume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetTrooperWrappedStats;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetWrappedGarrisonTotals;

class WrappedStatsTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableWrapped();
        $this->trooper = Trooper::factory()->asMember()->create();
    }

    public function test_counts_only_attended_troops_in_the_year(): void
    {
        $this->troop($this->trooper, '2026-03-14 10:00');
        $this->troop($this->trooper, '2026-07-04 10:00');
        $this->troop($this->trooper, '2025-12-31 10:00');
        $this->troop($this->trooper, '2027-01-01 10:00');
        $this->troop($this->trooper, '2026-05-01 10:00')
            ->update([EventTrooper::STATUS => EventTrooperStatus::CANCELLED]);

        $stats = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        $this->assertSame(2, $stats['troops']);
        $this->assertSame(1, $stats['months'][2]);
        $this->assertSame(1, $stats['months'][6]);
        $this->assertSame(0, $stats['months'][4]);
        $this->assertSame('2026-03-14', $stats['first_troop']['date']);
        $this->assertSame('2026-07-04', $stats['last_troop']['date']);
    }

    public function test_adds_up_hours_and_charity(): void
    {
        $this->troop($this->trooper, '2026-02-01 10:00', [
            EventShift::CHARITY_DIRECT_FUNDS => 500,
            EventShift::CHARITY_INDIRECT_FUNDS => 250.5,
            EventShift::CHARITY_NAME => 'Make-A-Wish',
        ]);
        $this->troop($this->trooper, '2026-02-08 10:00', [
            EventShift::CHARITY_HOURS => 5,
            EventShift::CHARITY_NAME => 'make-a-wish',
        ]);

        $stats = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        $this->assertSame(8, $stats['hours']);
        $this->assertSame(750.5, $stats['funds']);
        $this->assertSame(['Make-A-Wish'], $stats['charities']);
    }

    public function test_ranks_costumes_and_event_types_leaving_out_handler_badges(): void
    {
        $tk = Costume::factory()->withName('TK Stormtrooper')->create();
        $td = Costume::factory()->withName('TD Sandtrooper')->create();
        $handler = Costume::factory()->withName(Costume::HANDLER)->create();
        $parade = EventType::factory()->create([EventType::NAME => 'Parade']);

        $as_parade = ['event' => ['event_type_id' => $parade->id]];
        $this->troop($this->trooper, '2026-01-10 10:00', $as_parade, $td);
        $this->troop($this->trooper, '2026-01-11 10:00', $as_parade, $tk);
        $this->troop($this->trooper, '2026-01-12 10:00', [], $tk);
        $this->troop($this->trooper, '2026-01-13 10:00', [], $handler)
            ->update([EventTrooper::IS_HANDLER => true]);

        $stats = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        $this->assertSame([
            ['name' => 'TK Stormtrooper', 'troops' => 2],
            ['name' => 'TD Sandtrooper', 'troops' => 1],
        ], $stats['costumes']);
        $this->assertSame(1, $stats['handler_troops']);
        $this->assertSame(['name' => 'Parade', 'troops' => 2], $stats['event_types'][0]);
    }

    public function test_finds_the_squad_and_the_biggest_troop(): void
    {
        $wingmate = Trooper::factory()->asMember()->create([Trooper::DISPLAY_NAME => 'Wingmate']);
        $other = Trooper::factory()->asMember()->create([Trooper::DISPLAY_NAME => 'Other']);
        $small = $this->troop($this->trooper, '2026-04-01 10:00');
        $big = $this->troop(
            $this->trooper,
            '2026-04-02 10:00',
            ['event' => ['name' => 'Big Parade']],
        );
        $this->attend($wingmate, $small->event_shift);
        $this->attend($wingmate, $big->event_shift);
        $this->attend($other, $big->event_shift);
        TrooperCostume::factory()->forTrooper($wingmate)->create([
            TrooperCostume::IMAGE_URL_SM => 'https://example.test/wingmate.jpg',
        ]);

        $stats = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        $this->assertSame(
            [
                ['name' => 'Wingmate', 'troops' => 2, 'photo' => 'https://example.test/wingmate.jpg'],
                ['name' => 'Other', 'troops' => 1, 'photo' => null],
            ],
            $stats['squad'],
        );
        $this->assertSame('Big Parade', $stats['biggest_troop']['event']);
        $this->assertSame(3, $stats['biggest_troop']['troopers']);
    }

    public function test_overall_milestones_show_only_with_a_second_club(): void
    {
        $legion = Organization::factory()->asOrganization()->create();
        $rebel = Organization::factory()->asOrganization()->create();
        $earned = [TrooperAchievement::ACHIEVEMENT_DATE => '2026-03-14', TrooperAchievement::VALUE => true];
        TrooperAchievement::factory()->forTrooper($this->trooper)->create($earned);
        TrooperAchievement::factory()->forTrooper($this->trooper)->forOrganization($legion)->create($earned);

        $one_club = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        TrooperAchievement::factory()->forTrooper($this->trooper)->forOrganization($rebel)->create($earned);

        $two_clubs = GetTrooperWrappedStats::call(trooper: $this->trooper, year: 2026);

        $this->assertSame([$legion->id], array_column($one_club['milestones'], 'organization_id'));
        $this->assertEqualsCanonicalizing(
            [null, $legion->id, $rebel->id],
            array_column($two_clubs['milestones'], 'organization_id'),
        );
    }

    public function test_garrison_totals_count_everyone_once(): void
    {
        $friend = Trooper::factory()->asMember()->create();
        $shared = $this->troop(
            $this->trooper,
            '2026-06-01 10:00',
            [EventShift::CHARITY_DIRECT_FUNDS => 100],
        );
        $this->attend($friend, $shared->event_shift);
        $this->troop($this->trooper, '2026-06-02 10:00');

        $totals = GetWrappedGarrisonTotals::call(year: 2026);

        $this->assertSame(3, $totals['troops']);
        $this->assertSame(2, $totals['troopers']);
        $this->assertSame(9, $totals['hours']);
        $this->assertSame(100.0, $totals['funds']);
        $this->assertSame([$this->trooper->id => 2, $friend->id => 1], $totals['troop_counts']);
    }
}
