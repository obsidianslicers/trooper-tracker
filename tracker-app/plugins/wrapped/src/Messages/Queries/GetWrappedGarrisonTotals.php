<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use Carbon\CarbonImmutable;
use Hyperdrive\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The whole tracker's year, for the end of each Wrapped: troops, troopers, volunteer hours and
 * charity raised, plus each trooper's troop count to place them among everyone. Worked out once
 * an hour, since every Wrapped of the year asks for it.
 *
 * @method static array<string, mixed> call(int $year) troops, troopers, hours, funds, troop_counts
 */
final class GetWrappedGarrisonTotals extends Message
{
    public function __construct(private readonly int $year) {}

    /**
     * @return array{troops: int, troopers: int, hours: int, funds: float,
     *     troop_counts: array<int, int>}
     */
    public function handle(): array
    {
        $key = "wrapped:garrison:{$this->year}";

        return Cache::remember($key, now()->addHour(), $this->totals(...));
    }

    private function shiftHours(EventShift $shift): int
    {
        return $shift->effective_charity_hours * $shift->attended_count;
    }

    private function shiftFunds(EventShift $shift): float
    {
        return (float) $shift->charity_direct_funds + (float) $shift->charity_indirect_funds;
    }

    /**
     * @return array<string, mixed>
     */
    private function totals(): array
    {
        $troop_counts = $this->troopCounts();
        $shifts = $this->closedShifts();

        return [
            'troops' => array_sum($troop_counts),
            'troopers' => count($troop_counts),
            'hours' => (int) $shifts->sum($this->shiftHours(...)),
            'funds' => round((float) $shifts->sum($this->shiftFunds(...)), 2),
            'troop_counts' => $troop_counts,
        ];
    }

    /**
     * @return array<int, int> Troops by trooper ID.
     */
    private function troopCounts(): array
    {
        return EventTrooper::query()
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED)
            ->whereHas(
                'event_shift',
                fn (Builder $q) => $q->whereBetween(EventShift::SHIFT_STARTS_AT, $this->range()),
            )
            ->counted()
            ->selectRaw(EventTrooper::TROOPER_ID.', count(*) as troops')
            ->groupBy(EventTrooper::TROOPER_ID)
            ->pluck('troops', EventTrooper::TROOPER_ID)
            ->map(fn (mixed $troops): int => (int) $troops)
            ->all();
    }

    /**
     * Closed shifts of the year that someone attended, with how many did.
     *
     * @return Collection<int, EventShift>
     */
    private function closedShifts(): Collection
    {
        $attended = fn (Builder $q) => $q
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED);

        return EventShift::query()
            ->whereBetween(EventShift::SHIFT_STARTS_AT, $this->range())
            ->whereHas('event', fn (Builder $q) => $q->where(Event::STATUS, EventStatus::CLOSED))
            ->whereHas('event_troopers', $attended)
            ->withCount(['event_troopers as attended_count' => $attended])
            ->get();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(): array
    {
        $from = CarbonImmutable::create($this->year, 1, 1);

        return [$from, $from->endOfYear()];
    }
}
