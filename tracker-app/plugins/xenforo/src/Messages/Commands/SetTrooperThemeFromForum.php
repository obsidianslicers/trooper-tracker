<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Commands;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Observers\TrooperThemeObserver;

/**
 * A forum member picked one of the Troop Tracker styles, so their tracker theme follows. The
 * change isn't sent back to the forum, which already has it.
 *
 * @method static void call(Trooper $trooper, TrooperTheme $theme)
 */
final class SetTrooperThemeFromForum extends Message
{
    public function __construct(
        private readonly Trooper $trooper,
        private readonly TrooperTheme $theme,
    ) {}

    public function handle(): void
    {
        TrooperThemeObserver::withoutForumSync(function (): void
        {
            $this->trooper->update([Trooper::THEME => $this->theme]);
        });
    }
}
