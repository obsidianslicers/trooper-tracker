<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use TroopTracker\Plugins\GalacticHolidays\Enums\Holiday;

/**
 * Which holiday is on now. The days run midnight to midnight in the site's own time zone,
 * `TRACKER_CALENDAR_TIMEZONE` in .env (`APP_TIMEZONE` when that isn't set), not the visitor's.
 */
final class HolidayCalendar
{
    public const SLUG = 'galactic-holidays';

    public function __construct(private readonly PluginManager $plugins) {}

    /**
     * What $viewer sees now: today's holiday, or the one Command Staff are previewing.
     */
    public function current(?Trooper $viewer = null): ?Holiday
    {
        return $this->today() ?? $this->previewed($viewer);
    }

    /**
     * Today's holiday for everyone; null on other days and when it is switched off.
     */
    public function today(): ?Holiday
    {
        $now = $this->now();
        $dates = [$now->format('m-d'), $now->toDateString()];

        foreach (Holiday::cases() as $holiday)
        {
            if (in_array($this->dateOf($holiday), $dates, true) && $this->isSwitchedOn($holiday))
            {
                return $holiday;
            }
        }

        return null;
    }

    /**
     * When today's holiday ends, so a page left open goes back to normal; null in a preview.
     */
    public function endsAt(): ?CarbonImmutable
    {
        return $this->today() === null ? null : $this->now()->addDay()->startOfDay();
    }

    public function now(): CarbonImmutable
    {
        $timezone = config('tracker.calendar.timezone') ?: config('app.timezone');

        return CarbonImmutable::now((string) $timezone);
    }

    /**
     * Its date, as in Holiday::defaultDate(): the saved one, or the default when that isn't a
     * date (System Check says so).
     */
    public function dateOf(Holiday $holiday): string
    {
        return $this->savedDate($holiday) ?? $holiday->defaultDate();
    }

    public function hasValidDates(): bool
    {
        foreach (Holiday::cases() as $holiday)
        {
            if ($this->savedDate($holiday) === null)
            {
                return false;
            }
        }

        return true;
    }

    private function savedDate(Holiday $holiday): ?string
    {
        $setting = $holiday->dateSetting();
        $date = $setting === null ? null : $this->setting($setting);

        if (blank($date))
        {
            return $holiday->defaultDate();
        }

        $has_year = strlen($holiday->defaultDate()) > 5;
        $pattern = $has_year ? '/^(\d{4})-(\d{1,2})-(\d{1,2})$/' : '/^()(\d{1,2})-(\d{1,2})$/';

        if (preg_match($pattern, trim((string) $date), $match) !== 1)
        {
            return null;
        }

        // without a year, one with a February 29
        [$year, $month, $day] = [(int) ($match[1] ?: 2000), (int) $match[2], (int) $match[3]];

        if (!checkdate($month, $day, $year))
        {
            return null;
        }

        return ($has_year ? $match[1].'-' : '').sprintf('%02d-%02d', $month, $day);
    }

    private function previewed(?Trooper $viewer): ?Holiday
    {
        if ($viewer === null || !($viewer->is_administrator || $viewer->is_moderator))
        {
            return null;
        }

        foreach (Holiday::cases() as $holiday)
        {
            if ((bool) $this->setting($holiday->previewSetting()))
            {
                return $holiday;
            }
        }

        return null;
    }

    private function isSwitchedOn(Holiday $holiday): bool
    {
        return (bool) $this->setting($holiday->switchSetting());
    }

    private function setting(string $key): mixed
    {
        return $this->plugins->setting(self::SLUG, $key);
    }
}
