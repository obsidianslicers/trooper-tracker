<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Enums\EventTrooperStatus;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * The years a trooper can watch a Wrapped for: every year with enough troops, up to the newest
 * year that has opened. Newest first, as year => troops.
 *
 * @method static array<int, int> call(Trooper $trooper)
 */
final class GetWrappedYears extends Message
{
    public function __construct(private readonly Trooper $trooper) {}

    /**
     * @return array<int, int>
     */
    public function handle(WrappedSeason $season): array
    {
        $latest = $season->latestYear(viewer: $this->trooper);

        return EventTrooper::query()
            ->where(EventTrooper::TROOPER_ID, $this->trooper->id)
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED)
            ->counted()
            ->with('event_shift:'.EventShift::ID.','.EventShift::SHIFT_STARTS_AT)
            ->get([EventTrooper::ID, EventTrooper::EVENT_SHIFT_ID])
            ->map(fn (EventTrooper $et): int => $et->event_shift->shift_starts_at->year)
            ->filter(fn (int $year): bool => $year <= $latest)
            ->countBy()
            ->filter(fn (int $troops): bool => $troops >= $season->minimumTroops())
            ->sortKeysDesc()
            ->all();
    }
}
