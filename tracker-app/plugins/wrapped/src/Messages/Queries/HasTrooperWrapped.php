<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;

/**
 * Whether the trooper has a Wrapped for the year: the daily run keeps one for everyone with
 * enough troops.
 *
 * @method static bool call(Trooper $trooper, int $year)
 */
final class HasTrooperWrapped extends Message
{
    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
    ) {}

    public function handle(): bool
    {
        return once(fn (): bool => Wrapped::query()
            ->where(Wrapped::TROOPER_ID, $this->trooper->id)
            ->where(Wrapped::YEAR, $this->year)
            ->exists());
    }
}
