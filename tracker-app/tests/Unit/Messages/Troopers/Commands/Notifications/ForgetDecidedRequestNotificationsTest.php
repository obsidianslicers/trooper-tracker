<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Troopers\Commands\Notifications;

use App\Messages\Events\Commands\Verification\ApproveTroopCredit;
use App\Messages\Events\Commands\Verification\RejectTroopCredit;
use App\Messages\Troopers\Commands\Costumes\ApproveTrooperCostume;
use App\Messages\Troopers\Commands\Costumes\DenyTrooperCostume;
use App\Messages\Troopers\Commands\Membership\ApproveTrooperMembership;
use App\Messages\Troopers\Commands\Membership\DeleteTrooperRequests;
use App\Messages\Troopers\Commands\Membership\DenyTrooperRequest;
use App\Messages\Troopers\Commands\Notifications\ForgetDecidedRequestNotifications;
use App\Messages\Troopers\Commands\Permissions\DenyTrooperPermissions;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\PermissionRequest;
use App\Models\Trooper;
use App\Models\TrooperNotification;
use App\Models\TrooperRequest;
use App\Notifications\Admin\CostumeRequestSubmittedNotification;
use App\Notifications\Admin\PermissionRequestSubmittedNotification;
use App\Notifications\Admin\TrooperRegisteredNotification;
use App\Notifications\Admin\TrooperRequestSubmittedNotification;
use App\Notifications\Admin\TrooperResubmittedNotification;
use App\Notifications\Admin\TroopVerificationRequestedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCostumeReviews;
use Tests\TestCase;

class ForgetDecidedRequestNotificationsTest extends TestCase
{
    use BuildsCostumeReviews;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClubs();
        Notification::fake();
    }

    public function test_deciding_a_costume_forgets_every_officers_copy_of_it(): void
    {
        $trooper = $this->memberOf($this->garrison);
        $pending = $this->costumeFor($trooper, $this->club);
        $other = $this->costumeFor($this->memberOf($this->garrison), $this->club);
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $moderator = $this->moderatorOf($this->garrison);

        $this->copy($admin, CostumeRequestSubmittedNotification::class, ['trooper_costume_ids' => [$pending->id]]);
        $this->copy($moderator, CostumeRequestSubmittedNotification::class, ['trooper_costume_ids' => [$pending->id]]);
        $keep = $this->copy($admin, CostumeRequestSubmittedNotification::class, ['trooper_costume_ids' => [$other->id]]);
        //  sent before notifications carried ids: nothing to match it by
        $old = $this->copy($moderator, CostumeRequestSubmittedNotification::class, []);

        (new ApproveTrooperCostume($moderator, $pending))->handle();

        $this->assertEqualsCanonicalizing([$keep->id, $old->id], TrooperNotification::pluck('id')->all());
    }

    public function test_a_costume_copy_stays_while_another_club_on_it_still_waits(): void
    {
        $trooper = $this->memberOf($this->garrison);
        $this->memberOf($this->other_club, $trooper);
        $for_club = $this->costumeFor($trooper, $this->club);
        $for_other_club = $this->costumeFor($trooper, $this->other_club);
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $ids = ['trooper_costume_ids' => [$for_club->id, $for_other_club->id]];
        $this->copy($admin, CostumeRequestSubmittedNotification::class, $ids);

        (new DenyTrooperCostume($for_club))->handle();
        $this->assertSame(1, TrooperNotification::count());

        (new DenyTrooperCostume($for_other_club))->handle();
        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_a_troop_verification_copy_goes_once_its_officer_has_no_club_left_to_verify(): void
    {
        $troop = $this->awaitingTroop([$this->club->id, $this->other_club->id]);
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $this->copy($admin, TroopVerificationRequestedNotification::class, ['event_trooper_id' => $troop->id]);

        ApproveTroopCredit::call(event_trooper: $troop, organization_id: $this->club->id);
        $this->assertSame(1, TrooperNotification::count());

        RejectTroopCredit::call(event_trooper: $troop->refresh(), organization_id: $this->other_club->id);
        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_deciding_or_withdrawing_a_join_request_forgets_it(): void
    {
        $trooper = $this->memberOf($this->garrison);
        $denied = TrooperRequest::factory()->forTrooper($trooper)->create();
        $withdrawn = TrooperRequest::factory()->forTrooper($trooper)->create();
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $this->copy($admin, TrooperRequestSubmittedNotification::class, ['trooper_request_id' => $denied->id]);
        $this->copy($admin, TrooperRequestSubmittedNotification::class, ['trooper_request_id' => $withdrawn->id]);

        DenyTrooperRequest::call(trooper_request: $denied, suppress_notification: true);
        $this->assertSame(1, TrooperNotification::count());

        DeleteTrooperRequests::call(trooper: $trooper, primary_organization: $withdrawn->primary_organization);
        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_approving_a_registration_forgets_the_registered_and_resubmitted_copies(): void
    {
        $applicant = Trooper::factory()->asMember()->asPending()->create();
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $this->copy($admin, TrooperRegisteredNotification::class, ['trooper_id' => $applicant->id]);
        $this->copy($admin, TrooperResubmittedNotification::class, ['trooper_id' => $applicant->id]);

        ApproveTrooperMembership::call(trooper: $applicant);

        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_deciding_a_permission_request_forgets_it(): void
    {
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $request = PermissionRequest::factory()->forTrooper($this->memberOf($this->garrison))->create();
        $this->copy($admin, PermissionRequestSubmittedNotification::class, ['permission_request_id' => $request->id]);

        (new DenyTrooperPermissions($admin, $request))->handle();

        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_leaves_copies_whose_request_still_waits(): void
    {
        $applicant = Trooper::factory()->asMember()->asPending()->create();
        $admin = Trooper::factory()->asSystemOwner()->asActive()->create();
        $this->copy($admin, TrooperRegisteredNotification::class, ['trooper_id' => $applicant->id]);

        $forgotten = ForgetDecidedRequestNotifications::call(
            notification: TrooperRegisteredNotification::class,
            subject_id: $applicant->id,
        );

        $this->assertSame(0, $forgotten);
        $this->assertSame(1, TrooperNotification::count());
    }

    /**
     * @param  class-string  $type
     * @param  array<string, mixed>  $ids
     */
    private function copy(Trooper $officer, string $type, array $ids): TrooperNotification
    {
        return TrooperNotification::factory()->forTrooper($officer)->create([
            TrooperNotification::TYPE => $type,
            TrooperNotification::DATA => ['title' => 'Request', 'url' => '/admin'] + $ids,
        ]);
    }

    /**
     * @param  array<int, int>  $organization_ids
     */
    private function awaitingTroop(array $organization_ids): EventTrooper
    {
        $trooper = $this->memberOf($this->garrison, Trooper::factory()->asMember()->asUntrusted()->create());
        $event_shift = EventShift::factory()
            ->forEvent(Event::factory()->withOrganization($this->club)->create())
            ->create();

        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper($trooper)
            ->asGoing()
            ->create();
        $event_trooper->requestVerification($organization_ids);
        $event_trooper->save();

        return $event_trooper;
    }
}
