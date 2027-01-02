<?php

declare(strict_types=1);

namespace App\Messages\Events\Commands;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventTrooper;
use App\Models\ModelChange;
use Carbon\CarbonInterface;
use Hyperdrive\Message;
use Illuminate\Support\Facades\DB;

/**
 * Undoes what cancelling an event did to it, once it's set back to Open, Manual Selection or
 * Sign Up Locked: its cancelled shifts take the event's new status (a shift that has already
 * ended goes back to Closed, so CloseEventShiftsCommand doesn't ask its troopers "did you make
 * it?" a second time), and every sign-up the cancellation cancelled goes back to the status it
 * had. Sign-ups that were cancelled before the event was stay cancelled. The marker is cleared,
 * so cancelling the event again tells its roster again.
 *
 * Cancelling (SendEventCancelledNotificationsJob) overwrites each sign-up's status, so the one
 * to go back to comes from the sign-up's audit trail: the change the cancellation made is its
 * latest status change, to cancelled, made in the same transaction that set
 * cancel_notifications_sent_at.
 *
 * @method static void call(Event $event, EventStatus $status)
 */
final class ReopenCancelledEvent extends Message
{
    /**
     * How long before the cancellation marker the cancellation's own status changes can be: it
     * saves them in one transaction and sets the marker at the end.
     */
    public const CANCELLATION_WINDOW_SECONDS = 120;

    public function __construct(
        private readonly Event $event,
        private readonly EventStatus $status,
    ) {}

    public function handle(): void
    {
        $event = $this->event;
        $cancelled_at = $event->cancel_notifications_sent_at;

        DB::transaction(function () use ($event, $cancelled_at): void
        {
            foreach ($event->event_shifts as $shift)
            {
                if ($shift->status !== EventStatus::CANCELLED)
                {
                    continue;
                }

                $shift->status = $shift->shift_ends_at?->isPast() ? EventStatus::CLOSED : $this->status;
                $shift->save();

                if ($cancelled_at === null)
                {
                    continue;
                }

                foreach ($shift->event_troopers as $event_trooper)
                {
                    $previous = $this->statusBeforeCancelling($event_trooper, $cancelled_at);

                    if ($previous !== null)
                    {
                        $event_trooper->status = $previous;
                        $event_trooper->save();
                    }
                }
            }

            $event->cancel_notifications_sent_at = null;
            $event->save();
        });
    }

    private function statusBeforeCancelling(EventTrooper $event_trooper, CarbonInterface $cancelled_at): ?EventTrooperStatus
    {
        if ($event_trooper->status !== EventTrooperStatus::CANCELLED)
        {
            return null;
        }

        $change = ModelChange::query()
            ->where(ModelChange::AUDITABLE_TYPE, EventTrooper::class)
            ->where(ModelChange::AUDITABLE_ID, $event_trooper->id)
            ->where(ModelChange::FIELD_NAME, EventTrooper::STATUS)
            ->orderByDesc(ModelChange::ID)
            ->first();

        $made_by_the_cancellation = $change?->created_at !== null
            && $change->new_value === EventTrooperStatus::CANCELLED->value
            && $change->created_at->between(
                $cancelled_at->copy()->subSeconds(self::CANCELLATION_WINDOW_SECONDS),
                $cancelled_at,
            );

        if (!$made_by_the_cancellation)
        {
            return null;
        }

        $previous = EventTrooperStatus::tryFrom((string) $change->old_value);

        return $previous === EventTrooperStatus::CANCELLED ? null : $previous;
    }
}
