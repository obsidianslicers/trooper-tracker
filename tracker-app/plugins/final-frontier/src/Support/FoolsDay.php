<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\FinalFrontier\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;

/**
 * When the joke runs: all of one day a year (April 1st by default), midnight to midnight in the
 * tracker's time zone (TRACKER_CALENDAR_TIMEZONE, else APP_TIMEZONE), for everyone. With the
 * preview setting on, Command Staff ($viewer) see it on any day.
 */
final class FoolsDay
{
    public const SLUG = 'final-frontier';

    private const DEFAULT_DAY = '04-01';

    public function __construct(private readonly PluginManager $plugins) {}

    public function isActive(?CarbonImmutable $now = null, ?Trooper $viewer = null): bool
    {
        $now = $this->local($now);

        return $this->previews($viewer) || $now->isSameDay($this->day($now->year));
    }

    public function previews(?Trooper $viewer): bool
    {
        return $viewer !== null
            && ($viewer->is_administrator || $viewer->is_moderator)
            && (bool) $this->plugins->setting(self::SLUG, 'preview', false);
    }

    public function day(int $year): CarbonImmutable
    {
        $setting = (string) $this->plugins->setting(self::SLUG, 'day', self::DEFAULT_DAY);

        return $this->parse($year, $setting) ?? $this->parse($year, self::DEFAULT_DAY);
    }

    public function swapsWords(): bool
    {
        return (bool) $this->plugins->setting(self::SLUG, 'swap_words', true);
    }

    public function showsAwayMissions(): bool
    {
        return (bool) $this->plugins->setting(self::SLUG, 'away_missions', true);
    }

    /**
     * A made-up stardate for the top bar: the year, then how far through it today is, in
     * thousandths.
     */
    public function stardate(?CarbonImmutable $now = null): string
    {
        $now = $this->local($now);
        $thousandths = intdiv(($now->dayOfYear - 1) * 1000, $now->daysInYear);

        return sprintf('%d.%03d', $now->year, $thousandths);
    }

    /**
     * $now (or now) in the tracker's time zone, where the garrison's days start and end.
     */
    public function local(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now())->setTimezone($this->timezone());
    }

    private function timezone(): string
    {
        return (string) (config('tracker.calendar.timezone') ?: config('app.timezone'));
    }

    private function parse(int $year, string $value): ?CarbonImmutable
    {
        if (!preg_match('/^\s*(\d{1,2})-(\d{1,2})\s*$/', $value, $match))
        {
            return null;
        }

        [, $month, $day] = array_map('intval', $match);

        return checkdate($month, $day, $year)
            ? CarbonImmutable::create($year, $month, $day, 0, 0, 0, $this->timezone())
            : null;
    }
}
