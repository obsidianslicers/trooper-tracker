<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Commands;

use App\Enums\MembershipStatus;
use App\Models\Trooper;
use Hyperdrive\Message;
use Illuminate\Support\Collection;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetWrappedGarrisonTotals;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;
use TroopTracker\Plugins\Wrapped\Notifications\WrappedReadyNotification;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * Keeps every member's Wrapped for the year up to date and tells each one, once, that it is
 * ready. Runs daily while the year is featured, so a trooper whose first troop comes later in
 * December hears too, and the run after the year settles keeps everyone's numbers for good.
 * Does nothing before the opening day; with notifications off it only keeps the numbers.
 *
 * @method static int call(int $year)
 */
final class NotifyTroopersOfWrapped extends Message
{
    public function __construct(private readonly int $year) {}

    public function handle(WrappedSeason $season): int
    {
        if (!$season->isOpen($this->year))
        {
            return 0;
        }

        $sent = 0;

        foreach ($this->candidates($season)->chunk(100) as $ids)
        {
            foreach (Trooper::query()->whereIn(Trooper::ID, $ids)->get() as $trooper)
            {
                $sent += $this->notify($trooper, $season->notifies()) ? 1 : 0;
            }
        }

        return $sent;
    }

    /**
     * Troopers with enough troops who are still members.
     *
     * @return Collection<int, int>
     */
    private function candidates(WrappedSeason $season): Collection
    {
        $ids = collect(GetWrappedGarrisonTotals::call(year: $this->year)['troop_counts'])
            ->filter(fn (int $troops): bool => $troops >= $season->minimumTroops())
            ->keys();

        return Trooper::query()
            ->whereIn(Trooper::ID, $ids)
            ->whereIn(Trooper::MEMBERSHIP_STATUS, [
                MembershipStatus::ACTIVE,
                MembershipStatus::RESERVE,
                MembershipStatus::RETIRED,
            ])
            ->pluck(Trooper::ID);
    }

    private function notify(Trooper $trooper, bool $notifies): bool
    {
        $wrapped = GenerateTrooperWrapped::call(trooper: $trooper, year: $this->year);

        if ($wrapped === null || $wrapped->notified_at !== null || !$notifies)
        {
            return false;
        }

        $trooper->notify(
            new WrappedReadyNotification($this->year, $wrapped->stats['troops']),
        );
        $wrapped->update([Wrapped::NOTIFIED_AT => now()]);

        return true;
    }
}
