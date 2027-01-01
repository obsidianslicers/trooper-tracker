<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Observers;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Closure;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

use function Illuminate\Support\defer;

/**
 * A trooper who picks a theme on the tracker gets the matching Troop Tracker style on the forum,
 * when their forum account is linked and the forum has built that style.
 */
class TrooperThemeObserver
{
    private static bool $paused = false;

    /**
     * Runs the callback without sending theme changes to the forum (the forum made them).
     */
    public static function withoutForumSync(Closure $callback): void
    {
        self::$paused = true;

        try
        {
            $callback();
        }
        finally
        {
            self::$paused = false;
        }
    }

    public function updated(Trooper $trooper): void
    {
        if (self::$paused || !$trooper->wasChanged(Trooper::THEME) || !XenforoService::isConfigured())
        {
            return;
        }

        $xenforo = app(XenforoService::class);
        $user_id = $xenforo->resolve_user_id_for_trooper($trooper->id);
        $theme = $trooper->theme instanceof TrooperTheme ? $trooper->theme : TrooperTheme::tryFrom((string) $trooper->theme);

        if ($user_id === null || $theme === null)
        {
            return;
        }

        defer(fn () => app(XenforoService::class)->set_forum_style($user_id, $theme->value), 'xenforo-style-'.$trooper->id);
    }
}
