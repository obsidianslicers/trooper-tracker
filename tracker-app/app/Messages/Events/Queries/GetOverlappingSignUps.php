<?php

declare(strict_types=1);

namespace App\Messages\Events\Queries;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Hyperdrive\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A trooper's sign-ups on other shifts, of any event, whose times overlap $event_shift: the ones
 * that still hold a place (going, tentative, stand-by, pending a costume) on a shift and event that
 * aren't cancelled. A shift ending as the other starts doesn't overlap. In shift order.
 *
 * @method static Collection<int, EventTrooper> call(EventShift $event_shift, Trooper $trooper)
 */
final class GetOverlappingSignUps extends Message
{
    private const HOLDING_A_PLACE = [
        EventTrooperStatus::GOING,
        EventTrooperStatus::TENTATIVE,
        EventTrooperStatus::STAND_BY,
        EventTrooperStatus::PENDING,
    ];

    public function __construct(
        private readonly EventShift $event_shift,
        private readonly Trooper $trooper,
    ) {}

    public function handle(): Collection
    {
        return EventTrooper::query()
            ->where(EventTrooper::TROOPER_ID, $this->trooper->id)
            ->where(EventTrooper::EVENT_SHIFT_ID, '!=', $this->event_shift->id)
            ->whereIn(EventTrooper::STATUS, self::HOLDING_A_PLACE)
            ->whereHas('event_shift', function (Builder $q)
            {
                $q->where(EventShift::SHIFT_STARTS_AT, '<', $this->event_shift->shift_ends_at)
                    ->where(EventShift::SHIFT_ENDS_AT, '>', $this->event_shift->shift_starts_at)
                    ->where(EventShift::STATUS, '!=', EventStatus::CANCELLED)
                    ->whereHas('event', fn (Builder $e) => $e
                        ->whereNotIn(Event::STATUS, [EventStatus::CANCELLED, EventStatus::DRAFT]));
            })
            ->with('event_shift.event')
            ->get()
            ->sortBy(fn (EventTrooper $event_trooper) => $event_trooper->event_shift->shift_starts_at)
            ->values()
            ->toBase();
    }
}
