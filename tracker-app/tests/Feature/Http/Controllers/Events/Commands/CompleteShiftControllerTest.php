<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Events\Commands;

use App\Enums\EventTrooperStatus;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Models\OrganizationCostume;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperCostume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompleteShiftControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_returns_not_found_for_invalid_status_token(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $organization = Organization::factory()->create();
        $event = Event::factory()->withOrganization($organization)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()->forEventShift($event_shift)->forTrooper($trooper)->create();

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => 'invalid-token',
        ]));

        $response->assertNotFound();
    }

    public function test_invoke_updates_status_with_valid_token(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $organization = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($organization)->asMember()->create();

        $event = Event::factory()->withOrganization($organization)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()->forEventShift($event_shift)->forTrooper($trooper)->asGoing()->create();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete');
    }

    public function test_invoke_announces_the_answer_came_from_the_email(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $organization = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($organization)->asMember()->create();

        $event = Event::factory()->withOrganization($organization)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()->forEventShift($event_shift)->forTrooper($trooper)->asGoing()->create();

        $this->assertTrue($event->can_update_trooper_status);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => Crypt::encryptString(EventTrooperStatus::ATTENDED->value),
        ]));

        $response->assertSee("new CustomEvent('tracker:action'", false);
        $response->assertSee("name: 'attendance_confirmed'", false);
        $response->assertSee("status: 'attended', source: 'email'", false);
    }

    public function test_invoke_forbids_another_trooper_using_the_link(): void
    {
        $owner = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $other = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $organization = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($owner)->forOrganization($organization)->asMember()->create();

        $event = Event::factory()->withOrganization($organization)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()->forEventShift($event_shift)->forTrooper($owner)->asGoing()->create();

        $response = $this->actingAs($other)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => Crypt::encryptString(EventTrooperStatus::ATTENDED->value),
        ]));

        $response->assertForbidden();
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_shows_club_select_when_costume_has_multiple_eligible_clubs(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $event = Event::factory()->withOrganization($org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();

        // Seed a multi-club credit scenario directly for the confirmation flow.
        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => json_encode([$org1->id, $org2->id])]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_shows_club_select_even_when_organization_id_is_forced(): void
    {
        // organization_id is for capacity tracking only; credit selection (club-select form)
        // must still be shown whenever the trooper has multiple eligible parent clubs.
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $event = Event::factory()->withOrganization($org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create([EventTrooper::ORGANIZATION_ID => $org1->id]);

        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => json_encode([$org1->id, $org2->id])]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_skips_club_select_when_only_one_eligible_club(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        // trooper is only a member of org1, not org2
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();

        $event = Event::factory()->withOrganization($org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();

        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => json_encode([$org1->id, $org2->id])]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete');
        $this->assertSame(EventTrooperStatus::ATTENDED, $event_trooper->fresh()->status);
    }

    public function test_invoke_skips_club_select_when_all_eligible_clubs_share_same_parent(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();

        // One top-level parent with two child orgs — only one parent to choose from.
        $parent_org = Organization::factory()->create();
        $child_org1 = Organization::factory()->create([Organization::PARENT_ID => $parent_org->id]);
        $child_org2 = Organization::factory()->create([Organization::PARENT_ID => $parent_org->id]);

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($child_org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($child_org2)->asMember()->create();

        $event = Event::factory()->withOrganization($parent_org)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();

        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => json_encode([$child_org1->id, $child_org2->id])]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete');
        $this->assertSame(EventTrooperStatus::ATTENDED, $event_trooper->fresh()->status);
    }

    public function test_empty_costume_orgs_with_single_club_snapshots_org_at_confirmation(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org)->asMember()->create();

        $event = Event::factory()->withOrganization($org)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create(['is_handler' => true]);

        // Ensure costume_organization_ids is empty (Handler costumes have no OrganizationCostume records)
        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => null]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete');

        $fresh = $event_trooper->fresh();
        $this->assertSame(EventTrooperStatus::ATTENDED, $fresh->status);
        $this->assertEqualsCanonicalizing([$org->id], $fresh->costume_organization_ids);
    }

    public function test_empty_costume_orgs_with_multiple_clubs_shows_club_select(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $event = Event::factory()->withOrganization($org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create(['is_handler' => true]);

        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update(['costume_organization_ids' => null]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_no_costume_with_multiple_clubs_shows_club_select(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $event = Event::factory()->withOrganization($org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create([
                EventTrooper::COSTUME_ID => null,
                EventTrooper::COSTUME_ORGANIZATION_IDS => null,
                'is_handler' => false,
            ]);

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_shows_club_select_for_handler_when_observer_limited_costume_org_ids_to_one_club(): void
    {
        // Regression: when a handler is in two clubs but the event's can_attend only
        // included one, the observer sets costume_organization_ids to just that one club.
        // getEligibleCreditOrganizations() must bypass that and return the full membership
        // so the club-select form is shown.
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $event = Event::factory()->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $handler_costume = Costume::factory()->state(['name' => Costume::HANDLER])->create();

        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();

        // Simulate the observer having set costume_id + limited costume_organization_ids
        // to only org1 (because only org1 had can_attend = true for this event).
        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update([
                'costume_id' => $handler_costume->id,
                'costume_organization_ids' => json_encode([$org1->id]),
            ]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_shows_club_select_for_costumed_trooper_when_costume_org_ids_limited_to_one_club(): void
    {
        // Regression: when a non-handler costumed trooper has the costume approved in two clubs
        // but costume_organization_ids was narrowed to only one club (e.g. by an admin edit),
        // getEligibleCreditOrganizations() must use live approvals and still show the form.
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($org2)->asMember()->create();

        $costume = Costume::factory()->create();
        $org_costume1 = OrganizationCostume::factory()->forOrganization($org1)->forCostume($costume)->create();
        $org_costume2 = OrganizationCostume::factory()->forOrganization($org2)->forCostume($costume)->create();
        TrooperCostume::factory()->forTrooper($trooper)->forOrganizationCostume($org_costume1)->create();
        TrooperCostume::factory()->forTrooper($trooper)->forOrganizationCostume($org_costume2)->create();

        $event = Event::factory()->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();

        // Simulate costume_organization_ids narrowed to only org1 (e.g. by an admin edit).
        DB::table('tt_event_troopers')
            ->where('id', $event_trooper->id)
            ->update([
                'costume_id' => $costume->id,
                'costume_organization_ids' => json_encode([$org1->id]),
            ]);
        $event_trooper->refresh();

        $status = Crypt::encryptString(EventTrooperStatus::ATTENDED->value);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => $status,
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
    }

    public function test_invoke_auto_credits_root_costume_approval_for_child_unit_member(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $parent_org = Organization::factory()->create();
        $child_org = Organization::factory()->withParent($parent_org)->create();
        $costume = Costume::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($child_org)->asMember()->create();
        $org_costume = OrganizationCostume::factory()
            ->forOrganization($parent_org)
            ->forCostume($costume)
            ->create();
        TrooperCostume::factory()->forTrooper($trooper)->forOrganizationCostume($org_costume)->create();

        $event = Event::factory()->withOrganization($child_org)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->withCostume($costume)
            ->asGoing()
            ->create([EventTrooper::COSTUME_ORGANIZATION_IDS => null]);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => Crypt::encryptString(EventTrooperStatus::ATTENDED->value),
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete');
        $this->assertSame([$parent_org->id], $event_trooper->fresh()->costume_organization_ids);
    }

    public function test_invoke_shows_club_select_for_root_approvals_and_child_unit_memberships(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $parent_org1 = Organization::factory()->create();
        $parent_org2 = Organization::factory()->create();
        $child_org1 = Organization::factory()->withParent($parent_org1)->create();
        $child_org2 = Organization::factory()->withParent($parent_org2)->create();
        $costume = Costume::factory()->create();

        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($child_org1)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($child_org2)->asMember()->create();

        foreach ([$parent_org1, $parent_org2] as $parent_org)
        {
            $org_costume = OrganizationCostume::factory()
                ->forOrganization($parent_org)
                ->forCostume($costume)
                ->create();
            TrooperCostume::factory()->forTrooper($trooper)->forOrganizationCostume($org_costume)->create();
        }

        $event = Event::factory()->withOrganization($child_org1)->create();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->withCostume($costume)
            ->asGoing()
            ->create([EventTrooper::COSTUME_ORGANIZATION_IDS => null]);

        $response = $this->actingAs($trooper)->get(route('events.shift-complete', [
            'event_trooper' => $event_trooper->id,
            'status' => Crypt::encryptString(EventTrooperStatus::ATTENDED->value),
        ]));

        $response->assertOk();
        $response->assertViewIs('pages.events.shift-complete-club-select');
        $this->assertSame(EventTrooperStatus::GOING, $event_trooper->fresh()->status);
        $this->assertEqualsCanonicalizing(
            [$parent_org1->id, $parent_org2->id],
            $response->viewData('organizations')->pluck('id')->all()
        );
    }
}
