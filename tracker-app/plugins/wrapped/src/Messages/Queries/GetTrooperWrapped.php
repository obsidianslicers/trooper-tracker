<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * A trooper's Wrapped for a year: the kept copy while it is up to date, otherwise worked out now
 * without keeping it (GenerateTrooperWrapped keeps it). Null when the trooper had too few troops
 * that year.
 *
 * @method static Wrapped|null call(Trooper $trooper, int $year)
 */
final class GetTrooperWrapped extends Message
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

        if ($wrapped === null || !$season->isUpToDate($this->year, $wrapped->generated_at))
        {
            $stats = GetWrappedStoryStats::call(trooper: $this->trooper, year: $this->year);
            $wrapped = new Wrapped([
                Wrapped::TROOPER_ID => $this->trooper->id,
                Wrapped::YEAR => $this->year,
                Wrapped::STATS => $stats,
                Wrapped::GENERATED_AT => now(),
            ]);
        }

        $wrapped->setRelation('trooper', $this->trooper);

        return $wrapped->stats['troops'] >= $season->minimumTroops() ? $wrapped : null;
    }
}
