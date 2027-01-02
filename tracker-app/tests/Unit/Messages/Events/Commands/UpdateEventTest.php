<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Commands;

use App\Enums\EventStatus;
use App\Jobs\ReconcileEventRosterJob;
use App\Jobs\SendEventCancelledNotificationsJob;
use App\Jobs\SendEventCreatedNotificationsJob;
use App\Messages\Events\Commands\UpdateEvent;
use App\Messages\Events\Commands\UpdateEventDetails;
use App\Messages\Events\Commands\UpdateEventOrganizations;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class UpdateEventTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    private Trooper $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->admin = Trooper::factory()->asSystemOwner()->create();
    }

    public function test_handle_saves_details_and_organizations_then_reconciles_the_roster(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $messages = $this->fakeMessages([
            UpdateEventDetails::class => null,
            UpdateEventOrganizations::class => null,
        ]);
        $organizations = [['id' => 1]];

        $subject = new UpdateEvent($event, ['status' => 'open', 'organizations' => $organizations], $this->admin);
        $subject->handle();

        $messages->assertCalled(UpdateEventDetails::class);
        $messages->assertCalled(
            UpdateEventOrganizations::class,
            fn (array $params): bool => $params['data'] === $organizations
        );
        Queue::assertPushed(ReconcileEventRosterJob::class);
        Queue::assertNotPushed(SendEventCreatedNotificationsJob::class);
        Queue::assertNotPushed(SendEventCancelledNotificationsJob::class);
    }

    public function test_handle_announces_a_draft_when_it_opens(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::DRAFT]);

        $subject = new UpdateEvent($event, $this->form($event, EventStatus::OPEN), $this->admin);
        $subject->handle();

        Queue::assertPushed(SendEventCreatedNotificationsJob::class);
    }

    public function test_handle_tells_the_roster_when_an_open_event_is_cancelled(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);

        $subject = new UpdateEvent($event, $this->form($event, EventStatus::CANCELLED), $this->admin);
        $subject->handle();

        Queue::assertPushed(SendEventCancelledNotificationsJob::class);
    }

    public function test_handle_sends_nothing_when_a_draft_is_cancelled(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::DRAFT]);

        $subject = new UpdateEvent($event, $this->form($event, EventStatus::CANCELLED), $this->admin);
        $subject->handle();

        Queue::assertNotPushed(SendEventCreatedNotificationsJob::class);
        Queue::assertNotPushed(SendEventCancelledNotificationsJob::class);
    }

    public function test_handle_unlocks_the_locked_shifts_when_a_locked_event_reopens(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::SIGN_UP_LOCKED]);
        $locked = $this->shift($event, EventStatus::SIGN_UP_LOCKED);
        $closed = $this->shift($event, EventStatus::CLOSED);
        $this->runAfterResponseWork();

        $subject = new UpdateEvent($event, $this->form($event, EventStatus::OPEN), $this->admin);
        $subject->handle();
        $this->app->terminate();

        $this->assertSame(EventStatus::OPEN, $locked->fresh()->status);
        $this->assertTrue($locked->fresh()->is_open);
        $this->assertSame(EventStatus::CLOSED, $closed->fresh()->status);
    }

    public function test_handle_moves_locked_shifts_to_manual_selection_with_the_event(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::SIGN_UP_LOCKED]);
        $locked = $this->shift($event, EventStatus::SIGN_UP_LOCKED);
        $this->runAfterResponseWork();

        $form = $this->form($event, EventStatus::MANUAL_SELECTION);
        $subject = new UpdateEvent($event, $form, $this->admin);
        $subject->handle();
        $this->app->terminate();

        $this->assertSame(EventStatus::MANUAL_SELECTION, $locked->fresh()->status);
    }

    public function test_handle_leaves_shifts_alone_when_an_open_event_is_locked(): void
    {
        $event = Event::factory()->create([Event::STATUS => EventStatus::OPEN]);
        $open = $this->shift($event, EventStatus::OPEN);
        $this->runAfterResponseWork();

        $form = $this->form($event, EventStatus::SIGN_UP_LOCKED);
        $subject = new UpdateEvent($event, $form, $this->admin);
        $subject->handle();
        $this->app->terminate();

        $this->assertSame(EventStatus::OPEN, $open->fresh()->status);
        $this->assertTrue($open->fresh()->is_locked);
    }

    public function test_handle_undoes_the_cancellation_when_a_cancelled_event_reopens(): void
    {
        $event = Event::factory()->asCancelled()->create();
        $cancelled = $this->shift($event, EventStatus::CANCELLED);
        $this->runAfterResponseWork();

        $subject = new UpdateEvent($event, $this->form($event, EventStatus::OPEN), $this->admin);
        $subject->handle();
        $this->app->terminate();

        $this->assertSame(EventStatus::OPEN, $cancelled->fresh()->status);
        Queue::assertNotPushed(SendEventCreatedNotificationsJob::class);
        Queue::assertNotPushed(SendEventCancelledNotificationsJob::class);
    }

    /**
     * Fakes only the jobs, so the after-response closure that saves the shifts really runs.
     */
    private function runAfterResponseWork(): void
    {
        Queue::fake([
            ReconcileEventRosterJob::class,
            SendEventCreatedNotificationsJob::class,
            SendEventCancelledNotificationsJob::class,
        ]);
    }

    private function shift(Event $event, EventStatus $status): EventShift
    {
        // A shift can only be closed once it has ended.
        $starts_at = $status === EventStatus::CLOSED ? now()->subDay() : now()->addWeek();

        return EventShift::factory()->forEvent($event)->create([
            EventShift::STATUS => $status,
            EventShift::SHIFT_STARTS_AT => $starts_at,
            EventShift::SHIFT_ENDS_AT => $starts_at->copy()->addHours(4),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function form(Event $event, EventStatus $status): array
    {
        return [
            Event::NAME => $event->name,
            Event::STATUS => $status->value,
        ];
    }
}
