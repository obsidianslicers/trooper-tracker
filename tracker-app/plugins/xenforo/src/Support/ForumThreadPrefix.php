<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventShift;

/**
 * The thread prefix an event's forum thread should carry, from the plugin's Thread prefix
 * settings: Open, Full (every shift's trooper spots taken), Cancelled or Completed. Null when
 * that prefix isn't set, so the thread's prefix is left as it is.
 */
final class ForumThreadPrefix
{
    public const OPEN = 'open';

    public const FULL = 'full';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public static function configured(): bool
    {
        return array_filter((array) config('plugins.xenforo.prefixes', [])) !== [];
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

        $prefix_id = $key === null ? 0 : (int) config("plugins.xenforo.prefixes.{$key}", 0);

        return $prefix_id > 0 ? $prefix_id : null;
    }

    private static function isFull(Event $event): bool
    {
        $event->loadMissing('event_shifts.event', 'event_shifts.event_troopers');

        return $event->event_shifts->isNotEmpty()
            && $event->event_shifts->every(fn (EventShift $shift): bool => $shift->trooperSpotsLeft() === 0);
    }
}
