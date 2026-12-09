<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixTrooperAssignmentHierarchyCommandTest extends TestCase
{
    use RefreshDatabase;

    private Organization $club;

    private Organization $region;

    private Organization $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Organization::factory()->asOrganization()->withNodePath('9:')->create();
        $this->region = Organization::factory()->asRegion()->withParent($this->club)
            ->withNodePath('9:91:')->create();
        $this->unit = Organization::factory()->asUnit()->withParent($this->region)
            ->withNodePath('9:91:911:')->create();
    }

    public function test_keeps_membership_only_on_the_most_specific_level(): void
    {
        $trooper = Trooper::factory()->create();
        $club = $this->member($trooper, $this->club);
        $region = $this->member($trooper, $this->region);
        $unit = $this->member($trooper, $this->unit);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('Fixed 2 assignment(s).')
            ->assertExitCode(0);

        $this->assertFalse($club->fresh()->is_member);
        $this->assertFalse($region->fresh()->is_member);
        $this->assertTrue($unit->fresh()->is_member);
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $trooper = Trooper::factory()->create();
        $this->member($trooper, $this->club);
        $unit = $this->member($trooper, $this->unit);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('Fixed 1 assignment(s).');

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('No dirty assignments found.')
            ->assertExitCode(0);

        $this->assertTrue($unit->fresh()->is_member);
    }

    public function test_leaves_a_single_level_membership_alone(): void
    {
        $assignment = $this->member(Trooper::factory()->create(), $this->region);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('No dirty assignments found.');

        $this->assertTrue($assignment->fresh()->is_member);
    }

    public function test_only_compares_a_troopers_own_assignments(): void
    {
        $club_member = $this->member(Trooper::factory()->create(), $this->club);
        $this->member(Trooper::factory()->create(), $this->unit);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('No dirty assignments found.');

        $this->assertTrue($club_member->fresh()->is_member);
    }

    public function test_ignores_a_child_assignment_that_is_not_a_membership(): void
    {
        $trooper = Trooper::factory()->create();
        $club = $this->member($trooper, $this->club);
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($this->unit)
            ->asModerator()->create([TrooperAssignment::IS_MEMBER => false]);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('No dirty assignments found.');

        $this->assertTrue($club->fresh()->is_member);
    }

    public function test_a_club_whose_id_starts_the_same_is_not_a_parent(): void
    {
        $other_club = Organization::factory()->asOrganization()->withNodePath('99:')->create();
        $other_unit = Organization::factory()->asUnit()->withParent($other_club)
            ->withNodePath('99:991:')->create();
        $trooper = Trooper::factory()->create();
        $club = $this->member($trooper, $this->club);
        $this->member($trooper, $other_unit);

        $this->artisan('tracker:fix-trooper-assignment-hierarchy')
            ->expectsOutput('No dirty assignments found.');

        $this->assertTrue($club->fresh()->is_member);
    }

    /**
     * TrooperAssignmentObserver now refuses overlapping memberships, so the rows this command
     * repairs (written before that check) are created without model events.
     */
    private function member(Trooper $trooper, Organization $organization): TrooperAssignment
    {
        return TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($organization)
            ->asMember()
            ->createQuietly();
    }
}
