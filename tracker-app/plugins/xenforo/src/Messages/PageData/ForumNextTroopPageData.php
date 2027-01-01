<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumNextTroopResource;

/**
 * "My next troop" in the forum's upcoming troops widget: the soonest shift the forum member
 * reading it (by their trackerid) is going to or tentative for. Null when there is none.
 *
 * @method static array<string, mixed>|null call(int $trackerid)
 */
final class ForumNextTroopPageData extends Message
{
    public function __construct(private readonly int $trackerid) {}

    /**
     * @return array<string, mixed>|null
     */
    public function handle(): ?array
    {
        $shift = EventShift::query()
            ->where(EventShift::SHIFT_ENDS_AT, '>=', now())
            ->whereHas('event', fn ($events) => $events->whereIn(
                Event::STATUS,
                [EventStatus::OPEN, EventStatus::CLOSED],
            ))
            ->whereHas('event_troopers', fn ($sign_ups) => $sign_ups
                ->where(EventTrooper::TROOPER_ID, $this->trackerid)
                ->whereIn(EventTrooper::STATUS, EventTrooperStatus::intentToGoArray()))
            ->orderBy(EventShift::SHIFT_STARTS_AT)
            ->with('event')
            ->first();

        return $shift === null ? null : (new ForumNextTroopResource($shift))->resolve();
    }
}
