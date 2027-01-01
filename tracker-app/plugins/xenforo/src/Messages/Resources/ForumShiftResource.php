<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\EventTrooper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shift in the forum's event box; with its live roster (troopers and guests) in the box
 * itself, without it in the upcoming troops widget.
 *
 * @mixin EventShift
 */
final class ForumShiftResource extends JsonResource
{
    public function __construct(EventShift $shift, private readonly bool $with_roster = false)
    {
        parent::__construct($shift);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'time' => $this->timeForEventBox(),
            'spots_left' => $this->trooperSpotsLeft(),
            'stand_by' => $this->standByCount(),
            'roster' => $this->when($this->with_roster, fn (): array => $this->event_troopers
                ->sortBy(EventTrooper::SIGNED_UP_AT)
                ->map(fn (EventTrooper $event_trooper): array => (new ForumRosterTrooperResource($event_trooper))->resolve($request))
                ->values()
                ->all()),
            'guests' => $this->when($this->with_roster, fn (): array => $this->event_guests
                ->sortBy(EventGuest::SIGNED_UP_AT)
                ->map(fn (EventGuest $event_guest): array => (new ForumRosterGuestResource($event_guest))->resolve($request))
                ->values()
                ->all()),
        ];
    }

    /**
     * The event box already shows the event's date, so a shift on that day shows only its times;
     * a shift on another day of a multi-day event keeps its date.
     */
    private function timeForEventBox(): string
    {
        $event_start = $this->event->event_start;

        if ($event_start !== null && $event_start->isSameDay($this->shift_starts_at))
        {
            return $this->shift_starts_at->localFormat('g:ia')
                .' - '.$this->shift_ends_at->localFormat('g:ia');
        }

        return $this->time_display;
    }
}
