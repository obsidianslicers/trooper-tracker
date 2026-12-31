<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Support;

/**
 * The line after "Captain's log, stardate ..." in the top bar, one at random on each page.
 */
final class CaptainsLog
{
    /**
     * Keys in lang/<locale>/frontier.php.
     */
    public const ENTRIES = [
        'The garrison has boldly gone where no trooper has gone before: a different franchise.',
        'Engineering reports the helmets now come in gold, blue and red. Nobody ordered this.',
        'The armor has been replaced with comfortable stretchy uniforms. Morale is suspiciously high.',
        'Command Staff have been seen sitting in one big chair, pointing at the screen.',
        'Sensors detect one trooper who still has not confirmed last month\'s troop.',
        'The blasters have been set to stun. They still miss.',
        'Long-range scans show the parking situation at the convention center is unchanged.',
    ];

    public function entry(): string
    {
        return self::ENTRIES[array_rand(self::ENTRIES)];
    }
}
