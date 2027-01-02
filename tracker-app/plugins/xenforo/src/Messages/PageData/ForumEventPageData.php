<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumEventResource;

/**
 * The event box in an event's forum thread, and whether the forum member reading it (by the
 * trackerid the user sync stores on their forum profile) is signed up. Null for a draft.
 *
 * @method static array<string, mixed>|null call(Event $event, ?int $trackerid = null)
 */
final class ForumEventPageData extends Message
{
    public function __construct(
        private readonly Event $event,
        private readonly ?int $trackerid = null,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function handle(): ?array
    {
        if ($this->event->status === EventStatus::DRAFT)
        {
            return null;
        }

        $this->event->loadMissing(
            'event_shifts.event',
            'event_shifts.event_troopers.trooper',
            'event_shifts.event_troopers.costume',
            'event_shifts.event_guests.added_by_trooper',
        );

        $signed_up = $this->trackerid === null ? null : $this->event->event_shifts
            ->flatMap(fn (EventShift $shift) => $shift->event_troopers)
            ->contains(fn (EventTrooper $event_trooper): bool => $event_trooper->trooper_id === $this->trackerid
                && in_array($event_trooper->status, EventTrooperStatus::intentToGoArray(), true));

        return (new ForumEventResource($this->event, $signed_up, with_roster: true, reader_id: $this->trackerid, with_details: true))->resolve();
    }
}
