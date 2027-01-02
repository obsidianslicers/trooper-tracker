<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumTrooperThemesPageData;

/**
 * Troopers' tracker themes, for matching forum styles on Build:
 * GET /plugins/xenforo/forum-api/trooper-themes?ids=1,2,3
 */
final class ListForumTrooperThemesController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => ['required', 'string', 'max:5000']]);

        $ids = array_values(array_filter(
            array_map('intval', explode(',', $validated['ids'])),
            fn (int $id): bool => $id > 0,
        ));

        return response()->json(['themes' => (object) ForumTrooperThemesPageData::call(trooper_ids: $ids)]);
    }
}
