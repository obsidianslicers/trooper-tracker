<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a trooper can't sign up for a shift themselves (EventShift::signUpRefusal()). The first one
 * that applies, in the order checked. Like SignUpOutcome, it has no labels: whoever shows a
 * reason to members writes the sentence for it.
 */
enum SignUpRefusal: string
{
    /**
     * The event or shift isn't taking sign-ups (not Open or Manual Selection).
     */
    case SHIFT_NOT_OPEN = 'shift_not_open';

    /**
     * The event requires the mission brief to be acknowledged first, and it hasn't been.
     */
    case MISSION_BRIEF_NOT_ACKNOWLEDGED = 'mission_brief_not_acknowledged';

    /**
     * The trooper is a minor and none of the clubs that can attend accepts minors.
     */
    case MINORS_NOT_ALLOWED = 'minors_not_allowed';

    /**
     * The trooper is a minor and their guardian isn't signed up for the shift.
     */
    case GUARDIAN_NOT_SIGNED_UP = 'guardian_not_signed_up';

    /**
     * The trooper is already on the shift.
     */
    case ALREADY_SIGNED_UP = 'already_signed_up';

    /**
     * The trooper already has as many shifts on this event as it allows.
     */
    case SHIFT_LIMIT_REACHED = 'shift_limit_reached';
}
