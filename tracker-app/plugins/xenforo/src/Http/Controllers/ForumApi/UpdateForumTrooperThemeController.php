<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SetTrooperThemeFromForum;

/**
 * A forum member picked a Troop Tracker style: POST /plugins/xenforo/forum-api/troopers/{trooper}/theme
 * with theme=<tracker theme>. The only thing the forum can change on the tracker.
 */
final class UpdateForumTrooperThemeController
{
    public function __invoke(Request $request, Trooper $trooper): Response
    {
        $validated = $request->validate(['theme' => ['required', Rule::enum(TrooperTheme::class)]]);

        SetTrooperThemeFromForum::call(trooper: $trooper, theme: $validated['theme']);

        return response()->noContent();
    }
}
