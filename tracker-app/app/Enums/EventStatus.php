<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Defines the possible statuses for an event, in the order an event usually goes through them.
 */
enum EventStatus: string
{
    use HasEnumHelpers;

    /**
     * The event is in draft mode
     */
    case DRAFT = 'draft';
    /**
     * The event is open for sign-ups and is upcoming.
     */
    case OPEN = 'open';
    /**
     * Event sign-ups are stand-by only until manually approved by command staff.
     */
    case MANUAL_SELECTION = 'manualselection';
    /**
     * The event has been locked.
     */
    case SIGN_UP_LOCKED = 'locked';
    /**
     * The event has concluded.
     */
    case CLOSED = 'closed';
    /**
     * The event has been canceled.
     */
    case CANCELLED = 'cancelled';

    /**
     * Value => label in the order above, not alphabetically, for the status dropdowns.
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        $pairs = [];

        foreach (self::cases() as $case)
        {
            $pairs[$case->value] = $case->label();
        }

        return $pairs;
    }
}
