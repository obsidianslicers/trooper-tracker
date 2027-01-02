<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Enums\EventStatus;
use App\Models\Event;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumEventResource;

/**
 * The forum's upcoming troops widget: the next events open for sign-up, soonest first.
 *
 * @method static array<int, array<string, mixed>> call(int $limit = 5)
 */
final class ForumUpcomingEventsPageData extends Message
{
    public function __construct(private readonly int $limit = 5) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(): array
    {
        return Event::query()
            ->where(Event::STATUS, EventStatus::OPEN)
            ->where(Event::EVENT_START, '>=', now())
            ->orderBy(Event::EVENT_START)
            ->limit(max(1, min(10, $this->limit)))
            ->with('event_shifts.event_troopers', 'event_shifts.event')
            ->get()
            ->map(fn (Event $event): array => (new ForumEventResource($event))->resolve())
            ->all();
    }
}
