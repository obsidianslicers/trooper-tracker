<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Enums;

/**
 * What SyncForumThreadPrefixes found. A forum that couldn't be reached throws instead, so the
 * queue retries it.
 */
enum ThreadPrefixSyncOutcome: string
{
    case SYNCED = 'synced';
    case TURNED_OFF = 'turned_off';
    case NOT_CONNECTED = 'not_connected';
    case NO_EVENT_FORUMS = 'no_event_forums';
    case ADDON_TOO_OLD = 'addon_too_old';
}
