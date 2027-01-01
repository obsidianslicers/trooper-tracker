<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Models\EventShift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shift in the forum's event box.
 *
 * @mixin EventShift
 */
final class ForumShiftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'time' => $this->timeForEventBox(),
            'spots_left' => $this->trooperSpotsLeft(),
            'stand_by' => $this->standByCount(),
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
