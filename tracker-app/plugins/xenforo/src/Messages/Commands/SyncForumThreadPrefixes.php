<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Commands;

use Hyperdrive\Message;
use Illuminate\Support\Facades\Cache;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetEventForums;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

/**
 * Gets the event thread prefixes from the forum add-on (1.3.1), which makes them and allows them
 * in every event forum, so a garrison needs no prefix setup. Whenever the prefixes in use change
 * (first set up, or IDs saved in the plugin settings), upcoming event threads are relabelled
 * once instead of waiting for their next sign-up or edit.
 *
 * @method static bool call() whether the forum add-on gave its prefixes
 */
final class SyncForumThreadPrefixes extends Message
{
    public const APPLIED_CACHE = 'plugins.xenforo.thread_prefixes_applied';

    public function __construct() {}

    public function handle(XenforoService $xenforo): bool
    {
        if (!ForumThreadPrefix::enabled())
        {
            // Threads change while prefixes are off, so switching back on relabels them once
            Cache::forget(self::APPLIED_CACHE);

            return false;
        }

        if (!XenforoService::isConfigured())
        {
            return false;
        }

        $forum_ids = GetEventForums::call()->pluck('event_forum_id')->all();
        $prefixes = $forum_ids === [] ? null : $xenforo->ensure_thread_prefixes($forum_ids);

        if ($prefixes !== null)
        {
            Cache::forever(ForumThreadPrefix::FORUM_PREFIXES_CACHE, $prefixes);
        }

        $ids = ForumThreadPrefix::ids();

        if (array_filter($ids) !== [] && Cache::get(self::APPLIED_CACHE) !== $ids)
        {
            Cache::forever(self::APPLIED_CACHE, $ids);
            dispatch(new UpdateEventThreadPrefixesJob);
        }

        return $prefixes !== null;
    }
}
