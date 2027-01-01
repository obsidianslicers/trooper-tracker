<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumTroopersPageData;

/**
 * Trooper cards for a forum page: GET /plugins/xenforo/forum-api/troopers?ids=1,2,3
 */
final class ListForumTroopersController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => ['required', 'string', 'max:1000']]);

        $ids = array_values(array_filter(
            array_map('intval', explode(',', $validated['ids'])),
            fn (int $id): bool => $id > 0,
        ));

        return response()->json(['troopers' => (object) ForumTroopersPageData::call(trooper_ids: $ids)]);
    }
}
