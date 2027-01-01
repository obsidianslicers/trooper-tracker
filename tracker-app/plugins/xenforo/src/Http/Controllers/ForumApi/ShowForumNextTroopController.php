<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumNextTroopPageData;

/**
 * "My next troop" for the forum member reading the page: GET /plugins/xenforo/forum-api/next-troop?trackerid=
 */
final class ShowForumNextTroopController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['trackerid' => ['required', 'integer', 'min:1']]);

        return response()->json([
            'next_troop' => ForumNextTroopPageData::call(trackerid: (int) $validated['trackerid']),
        ]);
    }
}
