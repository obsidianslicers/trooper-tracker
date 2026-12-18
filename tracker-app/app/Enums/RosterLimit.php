<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The limit that keeps a trooper from a GOING spot on a shift
 * (EventRosterCapacityService::fullLimit()). The first full one, in the order checked. Like
 * SignUpRefusal, it has no labels: whoever shows it to members writes the sentence for it.
 */
enum RosterLimit: string
{
    /**
     * The shift has stations and their station is full, or they have no station.
     */
    case STATION = 'station';

    /**
     * The event's trooper limit is reached.
     */
    case TROOPERS = 'troopers';

    /**
     * The event's handler limit is reached (for a handler).
     */
    case HANDLERS = 'handlers';

    /**
     * The limit for the club they troop for is reached.
     */
    case CLUB = 'club';
}
