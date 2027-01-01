<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Observers;

use App\Models\EventGuest;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * Refreshes the guest list in an event's forum thread when its guests change.
 */
class EventGuestThreadObserver
{
    public function created(EventGuest $event_guest): void
    {
        $this->queueThreadSync($event_guest);
    }

    public function updated(EventGuest $event_guest): void
    {
        if ($event_guest->wasChanged([EventGuest::NAME, EventGuest::STATUS]))
        {
            $this->queueThreadSync($event_guest);
        }
    }

    public function deleted(EventGuest $event_guest): void
    {
        $this->queueThreadSync($event_guest);
    }

    public function restored(EventGuest $event_guest): void
    {
        $this->queueThreadSync($event_guest);
    }

    private function queueThreadSync(EventGuest $event_guest): void
    {
        //  the forum's live event box shows sign-ups itself
        if (!XenforoService::isConfigured() || app(XenforoService::class)->forum_shows_live_event_box())
        {
            return;
        }

        $event_guest->loadMissing('event_shift.event');

        $event_id = $event_guest->event_shift?->event?->getKey();

        if ($event_id !== null && EventThread::linked($event_id)?->hasFirstPost())
        {
            dispatch(new UpdateEventThreadJob($event_id));
        }
    }
}
