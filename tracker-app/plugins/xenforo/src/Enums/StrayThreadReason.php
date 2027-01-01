<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Enums;

/**
 * Why a thread in an event forum should move to the archive.
 */
enum StrayThreadReason: string
{
    case NOT_LINKED = 'not_linked';
    case CLOSED = 'closed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this)
        {
            self::NOT_LINKED => __('xenforo::admin.Not linked to an event'),
            self::CLOSED => __('xenforo::admin.Event closed'),
            self::CANCELLED => __('xenforo::admin.Event cancelled'),
        };
    }
}
