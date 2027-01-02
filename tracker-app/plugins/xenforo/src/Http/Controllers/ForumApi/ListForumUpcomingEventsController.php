<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumUpcomingEventsPageData;

/**
 * The forum's upcoming troops widget: GET /plugins/xenforo/forum-api/events?limit=5
 */
final class ListForumUpcomingEventsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:10']]);

        return response()->json([
            'events' => ForumUpcomingEventsPageData::call(limit: (int) ($validated['limit'] ?? 5)),
        ]);
    }
}
