<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Everything a trooper's Wrapped shows for a year: their own numbers, where they stand among
 * everyone who trooped that year, and the garrison's totals.
 *
 * @method static array<string, mixed> call(Trooper $trooper, int $year)
 */
final class GetWrappedStoryStats extends Message
{
    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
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
