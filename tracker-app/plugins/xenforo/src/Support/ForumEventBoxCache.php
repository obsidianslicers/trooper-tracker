<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use TroopTracker\Plugins\Xenforo\Services\XenforoService;

use function Illuminate\Support\defer;

/**
 * Clears an event's cached live box on the forum once a sign-up, cancellation, status change or
 * edit is saved. The call is deferred until the response is sent (or the job or command ends),
 * and named by event, so it goes once per event however many rows changed, with no queued job.
 */
final class ForumEventBoxCache
{
    public static function clear(?int $event_id): void
    {
        if ($event_id === null
            || !XenforoService::isConfigured()
            || !app(XenforoService::class)->forum_shows_live_event_box())
        {
            return;
        }

        defer(
            fn () => app(XenforoService::class)->clear_event_box_cache($event_id),
            'xenforo-event-box-'.$event_id,
        );
    }
}
