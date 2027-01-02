<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventShift;
use Illuminate\Support\Facades\Cache;

/**
 * The thread prefix an event's forum thread should carry: Open, Full (every shift's trooper
 * spots taken), Cancelled or Completed. A prefix ID saved in the plugin's Thread prefix settings
 * wins; otherwise it's the one the forum add-on made (SyncForumThreadPrefixes). Null when there
 * is neither, or "Use thread prefixes" is off, so the thread's prefix is left as it is.
 */
final class ForumThreadPrefix
{
    public const OPEN = 'open';

    public const FULL = 'full';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const KEYS = [self::OPEN, self::FULL, self::CANCELLED, self::COMPLETED];

    /**
     * The prefix IDs the forum add-on made, saved by SyncForumThreadPrefixes.
     */
    public const FORUM_PREFIXES_CACHE = 'plugins.xenforo.forum_thread_prefixes';

    public static function enabled(): bool
    {
        return (bool) config('plugins.xenforo.use_prefixes', false);
    }

    public static function configured(): bool
    {
        return array_filter(self::ids()) !== [];
    }

    /**
     * The prefix ID for each key, 0 where there is none.
     *
     * @return array<string, int>
     */
    public static function ids(): array
    {
        if (!self::enabled())
        {
            return array_fill_keys(self::KEYS, 0);
        }

        $forum = (array) Cache::get(self::FORUM_PREFIXES_CACHE, []);
        $ids = [];

        foreach (self::KEYS as $key)
        {
            $saved = (int) config("plugins.xenforo.prefixes.{$key}", 0);
            $ids[$key] = $saved > 0 ? $saved : (int) ($forum[$key] ?? 0);
        }

        return $ids;
    }

    public static function for(Event $event): ?int
    {
        $key = match ($event->status)
        {
            EventStatus::CANCELLED => self::CANCELLED,
            EventStatus::CLOSED => self::COMPLETED,
            EventStatus::OPEN, EventStatus::SIGN_UP_LOCKED, EventStatus::MANUAL_SELECTION => self::isFull($event)
                ? self::FULL
                : ($event->status === EventStatus::OPEN ? self::OPEN : null),
            default => null,
        };

        $prefix_id = $key === null ? 0 : self::ids()[$key];

        return $prefix_id > 0 ? $prefix_id : null;
    }

    private static function isFull(Event $event): bool
    {
        $event->loadMissing('event_shifts.event', 'event_shifts.event_troopers');

        return $event->event_shifts->isNotEmpty()
            && $event->event_shifts->every(fn (EventShift $shift): bool => $shift->trooperSpotsLeft() === 0);
    }
}
