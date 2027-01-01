<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumEventPageData;

/**
 * The forum's event box: GET /plugins/xenforo/forum-api/events/{event}?trackerid=
 */
final class ShowForumEventController
{
    public function __invoke(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate(['trackerid' => ['nullable', 'integer', 'min:1']]);

        $data = ForumEventPageData::call(
            event: $event,
            trackerid: isset($validated['trackerid']) ? (int) $validated['trackerid'] : null,
        );

        abort_if($data === null, 404);

        return response()->json(['event' => $data]);
    }
}
