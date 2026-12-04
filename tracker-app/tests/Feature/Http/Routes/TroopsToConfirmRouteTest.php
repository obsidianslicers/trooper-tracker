<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Routes;

use App\Enums\EventTrooperStatus;
use App\Enums\ShiftAttendanceOutcome;
use App\Models\EventTrooper;
use App\Models\MobileDevice;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperNotification;
use App\Notifications\Events\EventShiftCompletedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTroopsToConfirm;
use Tests\TestCase;

/**
 * "Did you make it?" in the mobile app's inbox, authenticated by the device's FCM token.
 */
class TroopsToConfirmRouteTest extends TestCase
{
    use BuildsTroopsToConfirm;
    use RefreshDatabase;

    private const TOKEN = 'device-token';

    private function trooperWithDevice(): Trooper
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        MobileDevice::factory()->create([MobileDevice::TROOPER_ID => $trooper->id, MobileDevice::FCM_TOKEN => self::TOKEN]);

        return $trooper;
    }

    private function answer(EventTrooper $troop, EventTrooperStatus $status, string $token = self::TOKEN)
    {
        return $this->withHeader('FCM-Token', $token)
            ->postJson(route('api.push-notifications.confirm-attendance', $troop), ['status' => $status->value]);
    }

    public function test_lists_the_troops_waiting_for_an_answer(): void
    {
        $trooper = $this->trooperWithDevice();
        $older = $this->troopToConfirm($trooper, ended_at: now()->subDays(3), event_name: 'Comic Con');
        $newer = $this->troopToConfirm($trooper, EventTrooperStatus::TENTATIVE);
        $this->troopToConfirm($trooper, EventTrooperStatus::ATTENDED, event_name: 'Already answered');

        $response = $this->withHeader('FCM-Token', self::TOKEN)
            ->getJson(route('api.push-notifications.troops-to-confirm'));

        $response->assertOk()->assertJsonCount(2);
        $this->assertSame([$older->id, $newer->id], $response->json('*.id'));
        $this->assertSame('Comic Con', $response->json('0.event_name'));
        $this->assertSame($older->event_shift->time_display, $response->json('0.shift_time'));
        $this->assertSame(
            "/events/details/{$older->event_shift->event_id}#shift-{$older->event_shift_id}",
            $response->json('0.url'),
        );
    }

    public function test_listing_needs_a_registered_device(): void
    {
        $this->trooperWithDevice();

        $this->getJson(route('api.push-notifications.troops-to-confirm'))->assertUnauthorized();
        $this->withHeader('FCM-Token', 'unknown')
            ->getJson(route('api.push-notifications.troops-to-confirm'))
            ->assertUnauthorized();
    }

    public function test_the_inbox_flags_attendance_reminders(): void
    {
        $trooper = $this->trooperWithDevice();
        TrooperNotification::factory()->forTrooper($trooper)->create([
            TrooperNotification::TYPE => EventShiftCompletedNotification::class,
        ]);
        TrooperNotification::factory()->forTrooper($trooper)->create();

        $response = $this->withHeader('FCM-Token', self::TOKEN)->getJson(route('api.push-notifications.index'));

        $response->assertOk();
        $this->assertEqualsCanonicalizing([true, false], $response->json('*.is_attendance_reminder'));
    }

    public function test_made_it_records_attended_and_deletes_the_reminder(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper);
        TrooperNotification::factory()->forTrooper($trooper)->create([
            TrooperNotification::TYPE => EventShiftCompletedNotification::class,
            TrooperNotification::DATA => ['title' => 'Event Shift Completed', EventShiftCompletedNotification::EVENT_TROOPER_ID => $troop->id],
        ]);

        $response = $this->answer($troop, EventTrooperStatus::ATTENDED);

        $response->assertOk()->assertJson([
            'outcome' => ShiftAttendanceOutcome::RECORDED->value,
            'message' => ShiftAttendanceOutcome::RECORDED->message(EventTrooperStatus::ATTENDED),
            'url' => null,
        ]);
        $this->assertSame(EventTrooperStatus::ATTENDED, $troop->fresh()->status);
        $this->assertSame(0, TrooperNotification::count());
    }

    public function test_missed_it_records_unable_to_attend(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper, EventTrooperStatus::TENTATIVE);

        $this->answer($troop, EventTrooperStatus::UNABLE_TO_ATTEND)->assertOk();

        $this->assertSame(EventTrooperStatus::UNABLE_TO_ATTEND, $troop->fresh()->status);
    }

    public function test_a_trooper_needing_verification_is_sent_to_a_moderator(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->asUntrusted()->create();
        MobileDevice::factory()->create([MobileDevice::TROOPER_ID => $trooper->id, MobileDevice::FCM_TOKEN => self::TOKEN]);
        $troop = $this->troopToConfirm($trooper);

        $this->answer($troop, EventTrooperStatus::ATTENDED)
            ->assertOk()
            ->assertJson([
                'outcome' => ShiftAttendanceOutcome::AWAITING_VERIFICATION->value,
                'message' => __('events.'.ShiftAttendanceOutcome::VERIFICATION_MESSAGE),
            ]);
        $this->assertSame(EventTrooperStatus::AWAITING_VERIFICATION, $troop->fresh()->status);
    }

    public function test_a_costume_crediting_more_than_one_club_gets_the_club_choice_page(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper);
        $second_club = Organization::factory()->create();
        TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($second_club)->asMember()->create();
        $troop->forceFill([EventTrooper::COSTUME_ORGANIZATION_IDS => [$troop->event_shift->event->organization_id, $second_club->id]])->saveQuietly();

        $response = $this->answer($troop, EventTrooperStatus::ATTENDED);

        $response->assertOk()->assertJson(['outcome' => ShiftAttendanceOutcome::CHOOSE_CLUB->value]);
        $url = $response->json('url');
        $this->assertStringStartsWith("/events/complete/{$troop->id}/", $url);
        $this->assertSame(EventTrooperStatus::GOING, $troop->fresh()->status);

        $this->actingAs($trooper)->get($url)->assertViewIs('pages.events.shift-complete-club-select');
    }

    public function test_only_the_trooper_who_signed_up_can_answer(): void
    {
        $this->trooperWithDevice();
        $troop = $this->troopToConfirm(Trooper::factory()->asActive()->create());

        $this->answer($troop, EventTrooperStatus::ATTENDED)->assertForbidden();

        $this->assertSame(EventTrooperStatus::GOING, $troop->fresh()->status);
    }

    public function test_past_the_grace_period_nothing_changes(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper, ended_at: now()->subDays(40));

        $this->answer($troop, EventTrooperStatus::ATTENDED)->assertForbidden();

        $this->assertSame(EventTrooperStatus::GOING, $troop->fresh()->status);
    }

    public function test_answering_needs_a_registered_device(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper);

        $this->answer($troop, EventTrooperStatus::ATTENDED, 'unknown')->assertUnauthorized();

        $this->assertSame(EventTrooperStatus::GOING, $troop->fresh()->status);
    }

    public function test_only_the_two_answers_are_accepted(): void
    {
        $trooper = $this->trooperWithDevice();
        $troop = $this->troopToConfirm($trooper);

        $this->answer($troop, EventTrooperStatus::GOING)->assertUnprocessable();

        $this->assertSame(EventTrooperStatus::GOING, $troop->fresh()->status);
    }
}
