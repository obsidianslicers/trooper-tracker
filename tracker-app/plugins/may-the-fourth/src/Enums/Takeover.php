<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\MayTheFourth\Enums;

/**
 * The two days a year that take over the site.
 */
enum Takeover: string
{
    case FOURTH = 'fourth';
    case FIFTH = 'fifth';

    /**
     * Its date every year, as month-day.
     */
    public function monthDay(): string
    {
        return match ($this)
        {
            self::FOURTH => '05-04',
            self::FIFTH => '05-05',
        };
    }

    /**
     * The plugin setting that shows it to Command Staff on any day.
     */
    public function previewSetting(): string
    {
        return 'preview_'.$this->value;
    }

    public function label(): string
    {
        return match ($this)
        {
            self::FOURTH => __('may-the-fourth::takeover.May the Fourth'),
            self::FIFTH => __('may-the-fourth::takeover.Revenge of the Fifth'),
        };
    }

    /**
     * The words shown during its entrance.
     */
    public function greeting(): string
    {
        return match ($this)
        {
            self::FOURTH => __('may-the-fourth::takeover.May the Fourth be with you'),
            self::FIFTH => __('may-the-fourth::takeover.Transmission seized by the Empire'),
        };
    }
}
