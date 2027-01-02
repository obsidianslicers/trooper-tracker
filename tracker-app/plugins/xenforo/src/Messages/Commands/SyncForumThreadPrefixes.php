<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Commands;

use Hyperdrive\Message;
use Illuminate\Support\Facades\Cache;
use TroopTracker\Plugins\Xenforo\Enums\ThreadPrefixSyncOutcome;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetEventForums;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

/**
 * Gets the event thread prefixes from the forum add-on (1.3.1), which makes them and allows them
 * in every event forum, so a garrison needs no prefix setup. Whenever the prefixes in use differ
 * from the ones upcoming threads were last relabelled with (first set up, IDs saved in the
 * plugin settings, switched back on), or $relabel asks for it, upcoming event threads are
 * relabelled once instead of waiting for their next sign-up or edit. UpdateEventThreadPrefixesJob
 * records the IDs only once every thread took them. Throws when the forum can't be reached.
 *
 * @method static ThreadPrefixSyncOutcome call(bool $relabel = false)
 */
final class SyncForumThreadPrefixes extends Message
{
    public function __construct(private readonly bool $relabel = false) {}

    public function handle(XenforoService $xenforo): ThreadPrefixSyncOutcome
    {
        if (!ForumThreadPrefix::enabled())
        {
            // Threads change while prefixes are off, so switching back on relabels them once
            Cache::forget(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE));

            return ThreadPrefixSyncOutcome::TURNED_OFF;
        }

        if (!XenforoService::isConfigured())
        {
            return ThreadPrefixSyncOutcome::NOT_CONNECTED;
        }

        if ($this->relabel)
        {
            // Asked for before the forum answers, so a sync that gives up still leaves the
            // next one to relabel
            Cache::forget(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE));
        }

        $forum_ids = GetEventForums::call()->pluck('event_forum_id')->all();
        $prefixes = $forum_ids === [] ? null : $xenforo->ensure_thread_prefixes($forum_ids);

        if ($prefixes !== null)
        {
            ForumThreadPrefix::rememberForumPrefixes($prefixes);
        }

        $ids = ForumThreadPrefix::ids();
        $applied = Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE));

        if (array_filter($ids) !== [] && ($this->relabel || $applied !== $ids))
        {
            dispatch(new UpdateEventThreadPrefixesJob);
        }

        return match (true)
        {
            $prefixes !== null => ThreadPrefixSyncOutcome::SYNCED,
            $forum_ids === [] => ThreadPrefixSyncOutcome::NO_EVENT_FORUMS,
            default => ThreadPrefixSyncOutcome::ADDON_TOO_OLD,
        };
    }
}
