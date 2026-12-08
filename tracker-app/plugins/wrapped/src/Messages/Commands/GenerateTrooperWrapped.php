<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Commands;

use App\Models\Trooper;
use Carbon\CarbonImmutable;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetTrooperWrappedStats;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetWrappedGarrisonTotals;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * Works out and keeps a trooper's Wrapped for a year. Until the year has settled (a week into
 * the next one) the numbers are brought up to date at most once an hour, so troops later in
 * December still count; after that the kept copy plays every time.
 *
 * Returns null when the trooper had too few troops that year for a Wrapped.
 *
 * @method static Wrapped|null call(Trooper $trooper, int $year)
 */
final class GenerateTrooperWrapped extends Message
{
    private const REFRESH_MINUTES = 60;

    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
    ) {}

    public function handle(WrappedSeason $season): ?Wrapped
    {
        $wrapped = Wrapped::query()
            ->where(Wrapped::TROOPER_ID, $this->trooper->id)
            ->where(Wrapped::YEAR, $this->year)
            ->first();

        if ($wrapped !== null && $this->isCurrent($wrapped, $season))
        {
            return $wrapped->stats['troops'] >= $season->minimumTroops() ? $wrapped : null;
        }

        $stats = $this->stats();

        if ($stats['troops'] < $season->minimumTroops())
        {
            $wrapped?->delete();

            return null;
        }

        return Wrapped::updateOrCreate(
            [Wrapped::TROOPER_ID => $this->trooper->id, Wrapped::YEAR => $this->year],
            [Wrapped::STATS => $stats, Wrapped::GENERATED_AT => now()],
        );
    }

    private function isCurrent(Wrapped $wrapped, WrappedSeason $season): bool
    {
        $generated_at = CarbonImmutable::instance($wrapped->generated_at);

        if ($season->isSettled($this->year, $generated_at))
        {
            return true;
        }

        return !$season->isSettled($this->year)
            && $generated_at->greaterThan(now()->subMinutes(self::REFRESH_MINUTES));
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $stats = GetTrooperWrappedStats::call(trooper: $this->trooper, year: $this->year);
        $garrison = GetWrappedGarrisonTotals::call(year: $this->year);
        $counts = $garrison['troop_counts'];
        $ahead = count(array_filter($counts, fn (int $troops): bool => $troops > $stats['troops']));

        $stats['standing'] = ['rank' => $ahead + 1, 'troopers' => max(count($counts), 1)];
        $stats['garrison'] = array_diff_key($garrison, ['troop_counts' => true]);

        return $stats;
    }
}
