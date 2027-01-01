<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumEventPageData;
use TroopTracker\Plugins\Xenforo\Models\EventThread;

/**
 * The event box for a forum thread, found by the thread: GET /plugins/xenforo/forum-api/threads/{thread_id}?trackerid=
 * A thread no event links to answers 404, so the forum shows no box.
 */
final class ShowForumThreadEventController
{
    public function __invoke(Request $request, int $thread_id): JsonResponse
    {
        $validated = $request->validate(['trackerid' => ['nullable', 'integer', 'min:1']]);

        $event = EventThread::forThread($thread_id)?->event;

        abort_if($event === null, 404);

        $data = ForumEventPageData::call(
            event: $event,
            trackerid: isset($validated['trackerid']) ? (int) $validated['trackerid'] : null,
        );

        abort_if($data === null, 404);

        return response()->json(['event' => $data]);
    }
}
