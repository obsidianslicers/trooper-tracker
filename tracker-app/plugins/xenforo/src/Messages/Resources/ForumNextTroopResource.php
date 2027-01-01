<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Models\Event;
use App\Models\EventShift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * "My next troop" in the forum's upcoming troops widget.
 *
 * @mixin EventShift
 */
final class ForumNextTroopResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'event_id' => $this->event->id,
            Event::NAME => $this->event->name,
            'when' => $this->shift_starts_at->localFormat('D, M j').' · '
                .$this->shift_starts_at->localFormat('g:ia'),
            'path' => route('events.display', ['event' => $this->event], false),
        ];
    }
}
