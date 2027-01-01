<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumTrooperResource;
use TroopTracker\Plugins\Xenforo\Models\TrooperForumSetting;

/**
 * Trooper cards for the posters on a forum page, keyed by trooper id. Minors, troopers who
 * aren't active, and troopers who hid their card are left out.
 *
 * @method static array<int, array<string, mixed>> call(array $trooper_ids)
 */
final class ForumTroopersPageData extends Message
{
    /**
     * @param  array<int, int>  $trooper_ids
     */
    public function __construct(private readonly array $trooper_ids) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(): array
    {
        $ids = array_slice(array_values(array_unique($this->trooper_ids)), 0, 100);

        return Trooper::query()
            ->active()
            ->whereIn(Trooper::ID, array_diff($ids, TrooperForumSetting::hiddenCardTrooperIds($ids)))
            ->get()
            ->reject(fn (Trooper $trooper): bool => $trooper->is_minor)
            ->mapWithKeys(fn (Trooper $trooper): array => [
                $trooper->id => (new ForumTrooperResource($trooper))->resolve(),
            ])
            ->all();
    }
}
