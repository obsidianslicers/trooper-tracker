<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use App\Enums\TrooperTheme;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumThemeResource;
use TroopTracker\Plugins\Xenforo\Support\ThemePalettes;

/**
 * The tracker's themes for the forum add-on's "Build forum styles" action.
 *
 * @method static array<int, array<string, mixed>> call()
 */
final class ForumThemesPageData extends Message
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(): array
    {
        $themes = [];

        foreach (ThemePalettes::all() as $key => $palette)
        {
            $themes[] = (new ForumThemeResource(['theme' => TrooperTheme::from($key)] + $palette))->resolve();
        }

        return $themes;
    }
}
