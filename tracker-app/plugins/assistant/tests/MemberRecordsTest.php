<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Enums\MembershipStatus;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventOrganization;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventType;
use App\Models\Organization;
use App\Models\OrganizationCostume;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperCostume;
use App\Models\TrooperOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTroopsToConfirm;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Messages\Queries\ExplainMemberSignUp;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberCostumes;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberSignUps;

/**
 * The lookups behind Ask's member-record tools: GetMemberSignUps, ExplainMemberSignUp and
 * GetMemberCostumes. Each reads only the asking member's own records.
 */
class MemberRecordsTest extends TestCase
{
    use BuildsTroopsToConfirm;
    use RefreshDatabase;

    private Trooper $trooper;

    private Organization $club;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $this->club = Organization::factory()->create([Organization::NAME => 'Midwest Garrison']);
        TrooperAssignment::factory()->forTrooper($this->trooper)->forOrganization($this->club)->asMember()->create();
    }

    public function test_sign_ups_lists_upcoming_places_and_recent_troops_with_what_waits_for_an_answer(): void
    {
        $shift = $this->openShift('Comic Con');
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->create([
            EventTrooper::STATUS => EventTrooperStatus::STAND_BY,
        ]);
        $this->troopToConfirm($this->trooper, event_name: 'Holiday Parade');
        $this->troopToConfirm($this->trooper, EventTrooperStatus::ATTENDED, now()->subDays(5), 'Library Day');

        $result = GetMemberSignUps::call(actor: $this->trooper);

        $this->assertSame(['Comic Con'], array_column($result['upcoming'], 'event'));
        $this->assertSame($shift->event_id, $result['upcoming'][0]['event_id']);
        $this->assertSame(EventTrooperStatus::STAND_BY->label(), $result['upcoming'][0]['status']);
        $this->assertSame(['Holiday Parade', 'Library Day'], array_column($result['recent'], 'event'));
        $this->assertTrue($result['recent'][0]['waiting_for_did_you_make_it']);
        $this->assertArrayNotHasKey('waiting_for_did_you_make_it', $result['recent'][1]);
    }

    public function test_sign_ups_and_explain_say_when_an_event_type_does_not_count_as_a_troop(): void
    {
        $social = $this->troopToConfirm($this->trooper, event_name: 'Holiday Social');
        $social->event_shift->event->update([
            Event::EVENT_TYPE_ID => EventType::factory()->uncounted()->create()->id,
        ]);
        $this->troopToConfirm($this->trooper, ended_at: now()->subDays(3), event_name: 'Library Day');

        $recent = GetMemberSignUps::call(actor: $this->trooper)['recent'];
        $explained = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $social->event_shift->event_id);

        $this->assertSame(['Holiday Social', 'Library Day'], array_column($recent, 'event'));
        $this->assertTrue($recent[0]['does_not_count_as_a_troop']);
        $this->assertArrayNotHasKey('does_not_count_as_a_troop', $recent[1]);
        $this->assertFalse($explained['counts_as_a_troop']);
    }

    public function test_sign_ups_leave_out_dropped_places_old_troops_and_other_members(): void
    {
        $shift = $this->openShift('Comic Con');
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->create([
            EventTrooper::STATUS => EventTrooperStatus::CANCELLED,
        ]);
        $this->troopToConfirm($this->trooper, ended_at: now()->subDays(45));
        $this->troopToConfirm(Trooper::factory()->asActive()->create());

        $result = GetMemberSignUps::call(actor: $this->trooper);

        $this->assertSame(['upcoming' => [], 'recent' => []], $result);
    }

    public function test_explain_gives_their_sign_up_on_a_shift_they_are_on(): void
    {
        $shift = $this->openShift('Comic Con');
        $costume = Costume::factory()->withName('Stormtrooper: ANH Stunt')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->asGoing()->withCostume($costume)->create();

        $result = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id);

        $this->assertSame('Comic Con', $result['event']);
        $this->assertSame(['Midwest Garrison'], $result['clubs_that_can_attend']);
        $this->assertSame(['Midwest Garrison'], $result['your_clubs_that_can_attend']);
        $this->assertTrue($result['counts_as_a_troop']);
        $this->assertSame(EventTrooperStatus::GOING->label(), $result['shifts'][0]['your_sign_up']);
        $this->assertSame('Stormtrooper: ANH Stunt', $result['shifts'][0]['your_costume']);
    }

    public function test_explain_says_a_full_shift_puts_them_on_stand_by(): void
    {
        $shift = $this->openShift('Comic Con', [Event::TROOPERS_ALLOWED => 1]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->asActive()->create())
            ->asGoing()->create([EventTrooper::IS_HANDLER => false]);

        $result = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id);

        $this->assertTrue($result['shifts'][0]['can_sign_up']);
        $this->assertStringContainsString('stand-by as number 1', $result['shifts'][0]['note']);
    }

    public function test_explain_says_which_limit_keeps_their_sign_up_on_stand_by_and_their_place(): void
    {
        $shift = $this->openShift('Comic Con', [Event::TROOPERS_ALLOWED => 1]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->asActive()->create())
            ->asGoing()->create([EventTrooper::IS_HANDLER => false]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->asActive()->create())
            ->create([
                EventTrooper::STATUS => EventTrooperStatus::STAND_BY,
                EventTrooper::IS_HANDLER => false,
                EventTrooper::SIGNED_UP_AT => now()->subHour(),
            ]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->create([
            EventTrooper::STATUS => EventTrooperStatus::STAND_BY,
            EventTrooper::IS_HANDLER => false,
            EventTrooper::SIGNED_UP_AT => now(),
        ]);

        $row = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id)['shifts'][0];

        $this->assertSame(EventTrooperStatus::STAND_BY->label(), $row['your_sign_up']);
        $this->assertSame("The shift's trooper spots are full.", $row['why_on_stand_by']);
        $this->assertSame(2, $row['place_in_stand_by_line']);
    }

    public function test_explain_says_command_staff_pick_on_a_manual_selection_event(): void
    {
        $shift = $this->openShift('Gala', [Event::STATUS => EventStatus::MANUAL_SELECTION]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->create([
            EventTrooper::STATUS => EventTrooperStatus::STAND_BY,
        ]);

        $row = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id)['shifts'][0];

        $this->assertStringContainsString('Command staff pick who goes', $row['why_on_stand_by']);
        $this->assertArrayNotHasKey('place_in_stand_by_line', $row);
    }

    public function test_explain_says_a_full_club_puts_a_new_sign_up_on_stand_by(): void
    {
        $shift = $this->openShift('Comic Con', club_spots: 1);
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->asActive()->create())
            ->asGoing()->create([
                EventTrooper::IS_HANDLER => false,
                EventTrooper::ORGANIZATION_ID => $this->club->id,
            ]);

        $row = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id)['shifts'][0];

        $this->assertTrue($row['can_sign_up']);
        $this->assertStringContainsString('The spots for Midwest Garrison are full', $row['note']);
        $this->assertStringContainsString('stand-by as number 1', $row['note']);
    }

    public function test_explain_says_why_they_cannot_sign_up(): void
    {
        $shift = $this->openShift('Comic Con', [Event::REQUIRE_MISSION_BRIEF_ACK => true]);

        $result = ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id);

        $this->assertFalse($result['shifts'][0]['can_sign_up']);
        $this->assertStringContainsString('mission brief', $result['shifts'][0]['why_not']);
    }

    public function test_explain_finds_no_draft_the_member_cannot_edit_and_no_unknown_event(): void
    {
        $shift = $this->openShift('Secret Planning', [Event::STATUS => EventStatus::DRAFT]);

        $this->assertNull(ExplainMemberSignUp::call(actor: $this->trooper, event_id: $shift->event_id));
        $this->assertNull(ExplainMemberSignUp::call(actor: $this->trooper, event_id: 999999));
    }

    public function test_costumes_split_approved_and_waiting_clubs_and_skip_clubs_that_only_offer_it(): void
    {
        $rebels = Organization::factory()->create([Organization::NAME => 'Rebel Legion']);
        $other = Organization::factory()->create([Organization::NAME => 'Mando Mercs']);
        foreach ([$this->club, $rebels] as $club)
        {
            TrooperOrganization::factory()->forTrooper($this->trooper)->forOrganization($club)
                ->withMembershipStatus(MembershipStatus::ACTIVE)->create();
        }

        $costume = Costume::factory()->withName('Han Solo (ANH)')->create();
        $approved = OrganizationCostume::factory()->forOrganization($this->club)->forCostume($costume)->create();
        $waiting = OrganizationCostume::factory()->forOrganization($rebels)->forCostume($costume)->create();
        OrganizationCostume::factory()->forOrganization($other)->forCostume($costume)->create();
        TrooperCostume::factory()->forTrooper($this->trooper)->forOrganizationCostume($approved)->create();
        TrooperCostume::factory()->forTrooper($this->trooper)->forOrganizationCostume($waiting)->pending()->create();

        $result = GetMemberCostumes::call(actor: $this->trooper);

        $this->assertSame([[
            'costume' => 'Han Solo (ANH)',
            'approved_by' => ['Midwest Garrison'],
            'waiting_for_approval_by' => ['Rebel Legion'],
        ]], $result);
    }

    /**
     * An open event in the trooper's club, with one shift in two days.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function openShift(string $name, array $attributes = [], ?int $club_spots = null): EventShift
    {
        $event = Event::factory()->withOrganization($this->club)->create($attributes + [
            Event::NAME => $name,
            Event::STATUS => EventStatus::OPEN,
            Event::EVENT_START => now()->addDays(2),
            Event::EVENT_END => now()->addDays(2)->addHours(4),
        ]);
        EventOrganization::factory()->state([
            EventOrganization::EVENT_ID => $event->id,
            EventOrganization::ORGANIZATION_ID => $this->club->id,
            EventOrganization::CAN_ATTEND => true,
            EventOrganization::TROOPERS_ALLOWED => $club_spots,
        ])->create();

        return EventShift::factory()->forEvent($event)->create([
            EventShift::STATUS => EventStatus::OPEN,
            EventShift::SHIFT_STARTS_AT => now()->addDays(2),
            EventShift::SHIFT_ENDS_AT => now()->addDays(2)->addHours(4),
        ]);
    }
}
