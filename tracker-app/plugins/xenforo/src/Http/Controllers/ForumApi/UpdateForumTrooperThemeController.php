<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use TroopTracker\Plugins\Xenforo\Http\Middleware\RequireForumKey;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SetTrooperThemeFromForum;

/**
 * A forum member picked a Troop Tracker style: POST /webhooks/xenforo/trooper-theme with
 * trackerid=<trooper> and theme=<tracker theme>, and the Forum read key in X-Tracker-Key. A
 * webhook, so it skips CSRF; the only thing the forum can change on the tracker.
 */
final class UpdateForumTrooperThemeController
{
    public function __invoke(Request $request): Response
    {
        abort_unless(RequireForumKey::matches($request), 404);

        $validated = $request->validate([
            'trackerid' => ['required', 'integer', Rule::exists(Trooper::class, Trooper::ID)],
            'theme' => ['required', Rule::enum(TrooperTheme::class)],
        ]);

        SetTrooperThemeFromForum::call(
            trooper: Trooper::findOrFail($validated['trackerid']),
            theme: $validated['theme'],
        );

        return response()->noContent();
    }
}
