<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Each trooper's tracker theme, keyed by trooper id, so the forum's Build can move members to
 * the matching Troop Tracker style. At most 500 ids a call.
 *
 * @method static array<int, string> call(array $trooper_ids)
 */
final class ForumTrooperThemesPageData extends Message
{
    public const MAX_IDS = 500;

    /**
     * @param  array<int, int>  $trooper_ids
     */
    public function __construct(private readonly array $trooper_ids) {}

    /**
     * @return array<int, string>
     */
    public function handle(): array
    {
        $ids = array_slice(array_values(array_unique($this->trooper_ids)), 0, self::MAX_IDS);

        return Trooper::query()
            ->whereIn(Trooper::ID, $ids)
            ->get([Trooper::ID, Trooper::THEME])
            ->mapWithKeys(fn (Trooper $trooper): array => [
                $trooper->id => ($trooper->theme instanceof TrooperTheme
                    ? $trooper->theme
                    : (TrooperTheme::tryFrom((string) $trooper->theme) ?? TrooperTheme::default()))->value,
            ])
            ->all();
    }
}
