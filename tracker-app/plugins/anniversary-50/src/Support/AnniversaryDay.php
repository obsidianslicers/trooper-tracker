<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Anniversary50\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;

/**
 * Whether the celebration is on now. Its one day runs midnight to midnight in the site's own time
 * zone, `TRACKER_CALENDAR_TIMEZONE` in .env (`APP_TIMEZONE` when that isn't set), not the visitor's.
 */
final class AnniversaryDay
{
    public const DEFAULT_DATE = '2027-05-25';

    public function __construct(private readonly PluginManager $plugins) {}

    /**
     * Whether $viewer sees it now: on the day everyone does, before it Command Staff can preview.
     */
    public function isOnFor(?Trooper $viewer = null): bool
    {
        return $this->isToday() || $this->previews($viewer);
    }

    public function isToday(): bool
    {
        return $this->today() === $this->date();
    }

    /**
     * When the day ends, so a page left open goes back to normal; null in a preview.
     */
    public function endsAt(): ?CarbonImmutable
    {
        return $this->isToday() ? $this->now()->addDay()->startOfDay() : null;
    }

    /**
     * Today's date for the site, which the browser keeps to play the entrance once a day.
     */
    public function today(): string
    {
        return $this->now()->toDateString();
    }

    /**
     * The celebration's date: the setting, or May 25, 2027 when that isn't a date (System Check
     * says so).
     */
    public function date(): string
    {
        return $this->hasValidDate() ? $this->savedDate() : self::DEFAULT_DATE;
    }

    public function hasValidDate(): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->savedDate(), $match) === 1
            && checkdate((int) $match[2], (int) $match[3], (int) $match[1]);
    }

    private function savedDate(): string
    {
        $date = $this->plugins->setting('anniversary-50', 'date');

        return blank($date) ? self::DEFAULT_DATE : trim((string) $date);
    }

    private function previews(?Trooper $viewer): bool
    {
        return $viewer !== null
            && ($viewer->is_administrator || $viewer->is_moderator)
            && (bool) $this->plugins->setting('anniversary-50', 'preview', false);
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('tracker.calendar.timezone'));
    }
}
