<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Commands;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Jobs\SendEventCancelledNotificationsJob;
use App\Messages\Events\Commands\ReopenCancelledEvent;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use App\Notifications\Events\EventCancelledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Each test cancels the event with the real cancellation job, so the sign-ups' audit trail is
 * the one production leaves behind.
 */
class ReopenCancelledEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_handle_puts_the_roster_back_as_it_was_before_the_event_was_cancelled(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $shift = $this->upcomingShift($event);
        $going = $this->signUp($shift, EventTrooperStatus::GOING);
        $stand_by = $this->signUp($shift, EventTrooperStatus::STAND_BY);
        $pending = $this->signUp($shift, EventTrooperStatus::PENDING);

        $this->cancel($event);
        $this->assertSame(EventTrooperStatus::CANCELLED, $going->fresh()->status);

        $this->travel(2)->days();
        $this->reopen($event, EventStatus::OPEN);

        $this->assertSame(EventStatus::OPEN, $shift->fresh()->status);
        $this->assertSame(EventTrooperStatus::GOING, $going->fresh()->status);
        $this->assertSame(EventTrooperStatus::STAND_BY, $stand_by->fresh()->status);
        $this->assertSame(EventTrooperStatus::PENDING, $pending->fresh()->status);
        $this->assertNull($event->fresh()->cancel_notifications_sent_at);
    }

    public function test_handle_leaves_a_trooper_who_had_cancelled_before_the_event_was_cancelled(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $shift = $this->upcomingShift($event);
        $left = $this->signUp($shift, EventTrooperStatus::GOING);
        $left->update([EventTrooper::STATUS => EventTrooperStatus::CANCELLED]);

        $this->travel(1)->hour();
        $this->cancel($event);
        $this->reopen($event, EventStatus::OPEN);

        $this->assertSame(EventTrooperStatus::CANCELLED, $left->fresh()->status);
    }

    public function test_handle_reopens_the_shifts_with_the_event_s_new_status(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $shift = $this->upcomingShift($event);

        $this->cancel($event);
        $this->reopen($event, EventStatus::MANUAL_SELECTION);

        $this->assertSame(EventStatus::MANUAL_SELECTION, $shift->fresh()->status);
    }

    public function test_handle_closes_a_shift_that_already_ended_and_keeps_its_attendance(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $ended = EventShift::factory()->forEvent($event)->asClosed()->create();
        $attended = $this->signUp($ended, EventTrooperStatus::ATTENDED);

        $this->cancel($event);
        $this->reopen($event, EventStatus::OPEN);

        $this->assertSame(EventStatus::CLOSED, $ended->fresh()->status);
        $this->assertSame(EventTrooperStatus::ATTENDED, $attended->fresh()->status);
    }

    public function test_handle_leaves_shifts_that_were_not_cancelled(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $shift = $this->upcomingShift($event);

        $this->cancel($event);
        $added_since = $this->upcomingShift($event, days: 8);
        $this->reopen($event, EventStatus::SIGN_UP_LOCKED);

        $this->assertSame(EventStatus::SIGN_UP_LOCKED, $shift->fresh()->status);
        $this->assertSame(EventStatus::OPEN, $added_since->fresh()->status);
    }

    public function test_handle_lets_a_second_cancellation_tell_the_roster_again(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $going = $this->signUp($this->upcomingShift($event), EventTrooperStatus::GOING);

        $this->cancel($event);
        $this->reopen($event, EventStatus::OPEN);
        $this->travel(1)->day();
        $this->cancel($event);

        Notification::assertSentToTimes($going->trooper, EventCancelledNotification::class, 2);
        $this->assertSame(EventTrooperStatus::CANCELLED, $going->fresh()->status);
    }

    private function cancel(Event $event): void
    {
        $event->update([Event::STATUS => EventStatus::CANCELLED]);

        (new SendEventCancelledNotificationsJob($event->fresh()))->handle();
    }

    private function reopen(Event $event, EventStatus $status): void
    {
        $event->update([Event::STATUS => $status]);

        ReopenCancelledEvent::call(event: $event->fresh(), status: $status);
    }

    private function upcomingShift(Event $event, int $days = 7): EventShift
    {
        return EventShift::factory()->forEvent($event)->create([
            EventShift::STATUS => EventStatus::OPEN,
            EventShift::SHIFT_STARTS_AT => now()->addDays($days),
            EventShift::SHIFT_ENDS_AT => now()->addDays($days)->addHours(4),
        ]);
    }

    private function signUp(EventShift $shift, EventTrooperStatus $status): EventTrooper
    {
        return EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper(Trooper::factory()->create())
            ->state([EventTrooper::STATUS => $status])
            ->create();
    }
}
