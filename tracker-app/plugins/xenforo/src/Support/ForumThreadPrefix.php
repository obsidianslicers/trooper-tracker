<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventShift;
use Illuminate\Support\Facades\Storage;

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
     * The prefix IDs the forum add-on made, saved by SyncForumThreadPrefixes per forum URL. A
     * file rather than the cache, so clearing the cache doesn't stop threads being labelled.
     */
    public const FORUM_PREFIXES_FILE = 'plugins/xenforo/thread-prefixes.json';

    /**
     * The prefix IDs upcoming threads were last relabelled with.
     */
    public const APPLIED_CACHE = 'plugins.xenforo.thread_prefixes_applied';

    /**
     * A cache key for one forum, so pointing the plugin at another forum doesn't reuse the
     * first forum's prefix IDs.
     */
    public static function cacheKey(string $name): string
    {
        return $name.'.'.self::forumKey();
    }

    /**
     * @return array<string, int>
     */
    public static function forumPrefixes(): array
    {
        return array_map('intval', (array) (self::storedForumPrefixes()[self::forumKey()] ?? []));
    }

    /**
     * @param  array<string, int>  $prefixes
     */
    public static function rememberForumPrefixes(array $prefixes): void
    {
        $stored = self::storedForumPrefixes();
        $stored[self::forumKey()] = $prefixes;

        Storage::disk('local')->put(self::FORUM_PREFIXES_FILE, (string) json_encode($stored));
    }

    /**
     * On when switched on (setting or XENFORO_USE_PREFIXES). Until either is set, a tracker that
     * already has prefix IDs set up keeps using them, as before the switch existed.
     */
    public static function enabled(): bool
    {
        $enabled = config('plugins.xenforo.use_prefixes');

        if ($enabled === null)
        {
            return array_filter(self::savedIds()) !== [];
        }

        return (bool) $enabled;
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

        $forum = self::forumPrefixes();
        $ids = [];

        foreach (self::savedIds() as $key => $saved)
        {
            $ids[$key] = $saved > 0 ? $saved : (int) ($forum[$key] ?? 0);
        }

        return $ids;
    }

    private static function forumKey(): string
    {
        return md5((string) config('plugins.xenforo.base_url'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function storedForumPrefixes(): array
    {
        $disk = Storage::disk('local');
        $stored = $disk->exists(self::FORUM_PREFIXES_FILE)
            ? json_decode((string) $disk->get(self::FORUM_PREFIXES_FILE), true)
            : null;

        return is_array($stored) ? $stored : [];
    }

    /**
     * The prefix IDs typed into the settings (or XENFORO_PREFIX_*), 0 where there is none.
     *
     * @return array<string, int>
     */
    private static function savedIds(): array
    {
        $ids = [];

        foreach (self::KEYS as $key)
        {
            $ids[$key] = max(0, (int) config("plugins.xenforo.prefixes.{$key}", 0));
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
