<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Support;

use App\Plugins\PluginManager;

/**
 * What April Fools' Day shows: the starship console's settings, words and stardate.
 */
final class FinalFrontier
{
    public function __construct(
        private readonly PluginManager $plugins,
        private readonly HolidayCalendar $calendar,
    ) {}

    public function showsAwayMissions(): bool
    {
        return (bool) $this->plugins->setting(HolidayCalendar::SLUG, 'april_fools_missions');
    }

    /**
     * The words to swap on the page; none when that is turned off.
     *
     * @return array<string, string>
     */
    public function words(): array
    {
        $words = __('galactic-holidays::words');
        $swaps = (bool) $this->plugins->setting(HolidayCalendar::SLUG, 'april_fools_words');

        return $swaps && is_array($words) ? $words : [];
    }

    /**
     * A made-up stardate for the top bar: the year, then how far through it today is, in
     * thousandths.
     */
    public function stardate(): string
    {
        $now = $this->calendar->now();
        $thousandths = intdiv(($now->dayOfYear - 1) * 1000, $now->daysInYear);

        return sprintf('%d.%03d', $now->year, $thousandths);
    }
}
