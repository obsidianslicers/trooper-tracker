<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Enums;

/**
 * What happened to one question. The controller turns everything but ANSWERED into a message.
 */
enum AskOutcome: string
{
    case ANSWERED = 'answered';

    /** No API key, or a monthly cap of 0. */
    case TURNED_OFF = 'turned_off';

    /** The month's spending cap is reached; Ask is back on the 1st. */
    case PAUSED_FOR_MONTH = 'paused_for_month';

    case TOO_MANY_PER_MINUTE = 'too_many_per_minute';

    case TOO_MANY_TODAY = 'too_many_today';

    /** Claude declined the question. */
    case DECLINED = 'declined';

    /** Claude could not be reached, or its answer could not be read. */
    case FAILED = 'failed';
}
