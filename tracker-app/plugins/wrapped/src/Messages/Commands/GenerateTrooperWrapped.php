<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Commands;

use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetWrappedStoryStats;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * Works out and keeps a trooper's Wrapped for a year. Until the year has settled (a week into
 * the next one) the kept numbers are brought up to date at most once an hour, so troops later in
 * December still count; the first run after that keeps them for good.
 *
 * Returns null, and keeps nothing, when the trooper had too few troops that year.
 *
 * @method static Wrapped|null call(Trooper $trooper, int $year)
 */
final class GenerateTrooperWrapped extends Message
{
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

        if ($wrapped !== null && $season->isUpToDate($this->year, $wrapped->generated_at))
        {
            return $wrapped->stats['troops'] >= $season->minimumTroops() ? $wrapped : null;
        }

        $stats = GetWrappedStoryStats::call(trooper: $this->trooper, year: $this->year);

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
}
