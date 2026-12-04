<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * The full date and time behind a "3 weeks ago", for the hover text on it, in the timezone the tracker
 * shows event times in.
 */
final class ExactTime
{
    public static function of(?CarbonInterface $time): ?string
    {
        if ($time === null)
        {
            return null;
        }

        $local = $time->copy()->timezone((string) config('tracker.calendar.timezone', config('app.timezone')));

        return $local->isoFormat('dddd, MMMM D, YYYY, h:mm A').' '.$local->format('T');
    }
}
