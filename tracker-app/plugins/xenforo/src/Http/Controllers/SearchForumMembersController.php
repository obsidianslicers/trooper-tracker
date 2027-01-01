<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\PageData\SearchForumMembersPageData;

/**
 * Forum members to @mention in the event page's reply box: GET /events/forum-members?q=
 */
final class SearchForumMembersController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:50']]);

        return response()->json(['members' => SearchForumMembersPageData::call(q: $validated['q'])]);
    }
}
