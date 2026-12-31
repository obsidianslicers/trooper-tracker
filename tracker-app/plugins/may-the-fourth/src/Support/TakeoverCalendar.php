<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\MayTheFourth\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use TroopTracker\Plugins\MayTheFourth\Enums\Takeover;

/**
 * Which takeover is on now. The days run midnight to midnight in the site's own time zone,
 * `TRACKER_CALENDAR_TIMEZONE` in .env (`APP_TIMEZONE` when that isn't set), not the visitor's.
 */
final class TakeoverCalendar
{
    public function __construct(private readonly PluginManager $plugins) {}

    /**
     * What $viewer sees now: today's takeover, or the one Command Staff are previewing.
     */
    public function current(?Trooper $viewer = null): ?Takeover
    {
        return $this->today() ?? $this->previewed($viewer);
    }

    public function today(): ?Takeover
    {
        $month_day = $this->now()->format('m-d');

        foreach (Takeover::cases() as $takeover)
        {
            if ($takeover->monthDay() === $month_day)
            {
                return $takeover;
            }
        }

        return null;
    }

    /**
     * When today's takeover ends, so a page left open goes back to normal; null in a preview.
     */
    public function endsAt(): ?CarbonImmutable
    {
        return $this->today() === null ? null : $this->now()->addDay()->startOfDay();
    }

    /**
     * Today's date for the site, which the browser keeps to play the entrance once a day.
     */
    public function date(): string
    {
        return $this->now()->toDateString();
    }

    private function previewed(?Trooper $viewer): ?Takeover
    {
        if ($viewer === null || !($viewer->is_administrator || $viewer->is_moderator))
        {
            return null;
        }

        foreach (Takeover::cases() as $takeover)
        {
            if ((bool) $this->plugins->setting(
                'may-the-fourth',
                $takeover->previewSetting(),
                false,
            ))
            {
                return $takeover;
            }
        }

        return null;
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('tracker.calendar.timezone'));
    }
}
