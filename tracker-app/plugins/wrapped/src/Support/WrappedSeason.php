<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Support;

use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * When a year's Wrapped can be watched: from its opening day (December 1st by default) on, for
 * ever. The menu points at it from that day until the end of January, and its numbers keep up
 * with late troops until a week after the year ends, then stay as they are.
 */
final class WrappedSeason
{
    public const SETTLE_DAYS = 7;

    public const REFRESH_MINUTES = 60;

    private const DEFAULT_OPENS_ON = '12-01';

    private const DEFAULT_MENU_UNTIL = '01-31';

    public function __construct(private readonly PluginManager $plugins) {}

    public function opensOn(int $year): CarbonImmutable
    {
        return $this->day($year, 'opens_on', self::DEFAULT_OPENS_ON);
    }

    /**
     * The last moment the menu links to $year's Wrapped, in the next year.
     */
    public function menuUntil(int $year): CarbonImmutable
    {
        return $this->day($year + 1, 'menu_until', self::DEFAULT_MENU_UNTIL)->endOfDay();
    }

    public function isOpen(int $year, ?CarbonImmutable $now = null): bool
    {
        return ($now ?? CarbonImmutable::now())->greaterThanOrEqualTo($this->opensOn($year));
    }

    /**
     * The newest year that can be watched.
     */
    public function latestYear(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();

        return $this->isOpen($now->year, $now) ? $now->year : $now->year - 1;
    }

    /**
     * The year the menu and the service record point at now, or null between seasons.
     */
    public function featuredYear(?CarbonImmutable $now = null): ?int
    {
        $now ??= CarbonImmutable::now();

        if ($this->isOpen($now->year, $now))
        {
            return $now->year;
        }

        return $now->lessThanOrEqualTo($this->menuUntil($now->year - 1)) ? $now->year - 1 : null;
    }

    /**
     * Once a year has ended and a week has passed for late confirmations, its numbers are kept
     * as they are.
     */
    public function isSettled(int $year, ?CarbonImmutable $now = null): bool
    {
        $settles = CarbonImmutable::create($year + 1, 1, 1)->addDays(self::SETTLE_DAYS);

        return ($now ?? CarbonImmutable::now())->greaterThanOrEqualTo($settles);
    }

    /**
     * Whether numbers worked out at $generated_at still hold: for good once worked out after the
     * year settled, otherwise for an hour.
     */
    public function isUpToDate(int $year, CarbonInterface $generated_at): bool
    {
        $generated_at = CarbonImmutable::instance($generated_at);

        if ($this->isSettled($year, $generated_at))
        {
            return true;
        }

        $fresh_after = CarbonImmutable::now()->subMinutes(self::REFRESH_MINUTES);

        return !$this->isSettled($year) && $generated_at->greaterThan($fresh_after);
    }

    public function minimumTroops(): int
    {
        return max(1, (int) $this->plugins->setting('wrapped', 'minimum_troops', 1));
    }

    public function notifies(): bool
    {
        return (bool) $this->plugins->setting('wrapped', 'notify', true);
    }

    /**
     * The garrison's own music for the story, if it set one.
     */
    public function musicUrl(): ?string
    {
        $url = trim((string) $this->plugins->setting('wrapped', 'music_url', ''));

        return $url === '' ? null : $url;
    }

    private function day(int $year, string $key, string $default): CarbonImmutable
    {
        return $this->parse($year, (string) $this->plugins->setting('wrapped', $key, $default))
            ?? $this->parse($year, $default);
    }

    private function parse(int $year, string $value): ?CarbonImmutable
    {
        if (!preg_match('/^\s*(\d{1,2})-(\d{1,2})\s*$/', $value, $match))
        {
            return null;
        }

        [, $month, $day] = array_map('intval', $match);

        return checkdate($month, $day, $year) ? CarbonImmutable::create($year, $month, $day) : null;
    }
}
