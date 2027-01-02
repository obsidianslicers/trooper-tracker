<?php

declare(strict_types=1);

namespace App\Messages\Events\Commands;

use App\Enums\EventStatus;
use App\Jobs\ReconcileEventRosterJob;
use App\Jobs\SendEventCancelledNotificationsJob;
use App\Jobs\SendEventCreatedNotificationsJob;
use App\Models\Event;
use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Saves the event edit form: details, organizations, then the roster and notifications that follow.
 *
 * Opening a draft opens its shifts and tells troopers about the event; unlocking a locked event
 * unlocks the shifts that took its lock; cancelling tells the roster; reopening a cancelled
 * event undoes the cancellation (ReopenCancelledEvent).
 *
 * @method static void call(Event $event, array $data, Trooper $updated_by_trooper)
 */
final class UpdateEvent extends Message
{
    /**
     * @param  array<string, mixed>  $data  The validated event form
     */
    public function __construct(
        private readonly Event $event,
        private readonly array $data,
        private readonly Trooper $updated_by_trooper,
    ) {}

    public function handle(): void
    {
        $current_status = $this->event->status;
        $updated_status = EventStatus::from($this->data['status']);

        UpdateEventDetails::call(event: $this->event, data: $this->data);
        UpdateEventOrganizations::call(event: $this->event, data: $this->data['organizations'] ?? []);

        dispatch(new ReconcileEventRosterJob($this->event, $this->updated_by_trooper));

        if ($current_status === $updated_status)
        {
            return;
        }

        if ($current_status === EventStatus::DRAFT && $this->opensSignUps($updated_status))
        {
            $this->setShiftsAfterResponse($updated_status);

            dispatch(new SendEventCreatedNotificationsJob($this->event));
        }
        elseif ($this->unlocks($current_status, $updated_status))
        {
            $this->setShiftsAfterResponse($updated_status, only_from: EventStatus::SIGN_UP_LOCKED);
        }
        elseif ($current_status === EventStatus::CANCELLED && $this->opensSignUps($updated_status))
        {
            $this->reopenAfterResponse($updated_status);
        }
        elseif ($current_status !== EventStatus::DRAFT && $updated_status === EventStatus::CANCELLED)
        {
            dispatch(new SendEventCancelledNotificationsJob($this->event));
        }
    }

    private function opensSignUps(EventStatus $status): bool
    {
        return in_array(
            $status,
            [EventStatus::OPEN, EventStatus::MANUAL_SELECTION, EventStatus::SIGN_UP_LOCKED],
            true,
        );
    }

    private function unlocks(EventStatus $from, EventStatus $to): bool
    {
        return $from === EventStatus::SIGN_UP_LOCKED
            && in_array($to, [EventStatus::OPEN, EventStatus::MANUAL_SELECTION], true);
    }

    private function reopenAfterResponse(EventStatus $status): void
    {
        $event = $this->event;

        dispatch(fn () => ReopenCancelledEvent::call(event: $event, status: $status))->afterResponse();
    }

    /**
     * A draft's shifts all take its new status. Leaving Sign Up Locked moves only the shifts
     * still locked: opening a draft as locked locks every shift, and a shift stays locked
     * (EventShift::is_locked) until its own status changes.
     */
    private function setShiftsAfterResponse(EventStatus $status, ?EventStatus $only_from = null): void
    {
        $event = $this->event;

        dispatch(function () use ($event, $status, $only_from)
        {
            foreach ($event->event_shifts as $shift)
            {
                if ($only_from !== null && $shift->status !== $only_from)
                {
                    continue;
                }

                $shift->status = $status;
                $shift->save();
            }
        })->afterResponse();
    }
}
