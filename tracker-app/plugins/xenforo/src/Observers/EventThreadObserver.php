<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Observers;

use App\Models\Event;
use TroopTracker\Plugins\Xenforo\Jobs\DeleteEventThreadJob;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumEventBoxCache;

/**
 * Keeps an event's forum thread in step with the event.
 */
class EventThreadObserver
{
    /**
     * Fields shown in the thread's first post and title when the live event box shows the rest:
     * the title has the date, the fallback post the name, venue and address.
     */
    private const LIVE_BOX_THREAD_FIELDS = [
        Event::NAME,
        Event::VENUE,
        Event::VENUE_ADDRESS,
        Event::EVENT_START,
    ];

    /**
     * Fields shown in the full first post of a thread posted before the live event box.
     */
    private const THREAD_FIELDS = [
        Event::NAME,
        Event::VENUE,
        Event::VENUE_ADDRESS,
        Event::EVENT_START,
        Event::EVENT_END,
        Event::EVENT_WEBSITE,
        Event::EXPECTED_ATTENDEES,
        Event::REQUESTED_NUMBER_CHARACTERS,
        Event::REQUESTED_CHARACTER_TYPES,
        Event::SECURE_STAGING_AREA,
        Event::ALLOW_BLASTERS,
        Event::ALLOW_PROPS,
        Event::PARKING_AVAILABLE,
        Event::ACCESSIBLE,
        Event::AMENITIES,
        Event::COMMENTS,
        Event::REFERRED_BY,
    ];

    public function updated(Event $event): void
    {
        if (!XenforoService::isConfigured())
        {
            return;
        }

        ForumEventBoxCache::clear($event->id);

        $thread = EventThread::linked($event->id);
        $fields = $thread?->has_live_box ? self::LIVE_BOX_THREAD_FIELDS : self::THREAD_FIELDS;

        if ($thread?->hasFirstPost() && $event->wasChanged($fields))
        {
            dispatch(new UpdateEventThreadJob($event->id));
        }
    }

    public function deleted(Event $event): void
    {
        if (!XenforoService::isConfigured())
        {
            return;
        }

        $thread = EventThread::linked($event->id);

        if ($thread !== null)
        {
            dispatch(new DeleteEventThreadJob($event->id, (int) $thread->thread_id))->afterCommit();
        }
    }
}
