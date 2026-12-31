<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Enums;

/**
 * The days that take over the site. If two fall on the same day, the first here wins.
 */
enum Holiday: string
{
    case APRIL_FOOLS = 'april_fools';
    case LEGION = 'legion';
    case FOURTH = 'fourth';
    case FIFTH = 'fifth';
    case ANNIVERSARY = 'anniversary';
    case LIFE_DAY = 'life_day';

    /**
     * Its date: month-day for one that comes back every year, or year-month-day for one that
     * happens once.
     */
    public function defaultDate(): string
    {
        return match ($this)
        {
            self::APRIL_FOOLS => '04-01',
            self::LEGION => '05-01',
            self::FOURTH => '05-04',
            self::FIFTH => '05-05',
            self::ANNIVERSARY => '2027-05-25',
            self::LIFE_DAY => '11-17',
        };
    }

    /**
     * The plugin setting that moves it, for the days that can move.
     */
    public function dateSetting(): ?string
    {
        return match ($this)
        {
            self::APRIL_FOOLS, self::ANNIVERSARY => $this->value.'_date',
            default => null,
        };
    }

    /**
     * The plugin setting that turns it on or off.
     */
    public function switchSetting(): string
    {
        return $this->value;
    }

    /**
     * The plugin setting that shows it to Command Staff on any day.
     */
    public function previewSetting(): string
    {
        return $this->value.'_preview';
    }

    public function label(): string
    {
        return match ($this)
        {
            self::APRIL_FOOLS => __('galactic-holidays::takeover.April Fools\' Day'),
            self::LEGION => __('galactic-holidays::takeover.501st Day'),
            self::FOURTH => __('galactic-holidays::takeover.May the Fourth'),
            self::FIFTH => __('galactic-holidays::takeover.Revenge of the Fifth'),
            self::ANNIVERSARY => __('galactic-holidays::takeover.50 years of Star Wars'),
            self::LIFE_DAY => __('galactic-holidays::takeover.Life Day'),
        };
    }

    /**
     * The words shown during its entrance.
     */
    public function greeting(): string
    {
        return match ($this)
        {
            self::APRIL_FOOLS => __('galactic-holidays::takeover.Beaming aboard'),
            self::LEGION => __('galactic-holidays::takeover.Happy 501st Day'),
            self::FOURTH => __('galactic-holidays::takeover.May the Fourth be with you'),
            self::FIFTH => __('galactic-holidays::takeover.Transmission seized by the Empire'),
            self::ANNIVERSARY => __('galactic-holidays::takeover.1977–2027'),
            self::LIFE_DAY => __('galactic-holidays::takeover.Happy Life Day'),
        };
    }
}
