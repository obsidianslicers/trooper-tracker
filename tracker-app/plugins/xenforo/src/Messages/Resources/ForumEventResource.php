<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventShift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use TroopTracker\Plugins\Xenforo\Models\EventThread;

/**
 * An event for the forum: the event box in its thread and the upcoming troops widget. `path` is
 * the event page on the tracker, for the add-on to open through /go. The box also gets the
 * event's details and its thread, so the forum shows the details only to members who can read
 * that thread.
 *
 * @mixin Event
 */
final class ForumEventResource extends JsonResource
{
    public function __construct(
        Event $event,
        private readonly ?bool $signed_up = null,
        private readonly bool $with_roster = false,
        private readonly ?int $reader_id = null,
        private readonly bool $with_details = false,
    ) {
        parent::__construct($event);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $shifts = $this->event_shifts->sortBy(EventShift::SHIFT_STARTS_AT)->values();

        return [
            Event::ID => $this->id,
            Event::NAME => $this->name,
            Event::STATUS => $this->status->value,
            'status_label' => $this->status->label(),
            'is_open' => $this->status === EventStatus::OPEN,
            'venue' => $this->venue,
            'date' => $this->full_date_display,
            'path' => route('events.display', ['event' => $this->resource], false),
            'requires_costume' => $this->requiresCostume(),
            'shifts' => $shifts
                ->map(fn (EventShift $shift): array => (new ForumShiftResource($shift, $this->with_roster, $this->reader_id))->resolve($request))
                ->all(),
            'signed_up' => $this->signed_up,
            'thread_id' => $this->when($this->with_details, fn (): ?int => EventThread::linked($this->id)?->thread_id),
            'details' => $this->when($this->with_details, fn (): array => (new ForumEventDetailsResource($this->resource))->resolve($request)),
        ];
    }
}
