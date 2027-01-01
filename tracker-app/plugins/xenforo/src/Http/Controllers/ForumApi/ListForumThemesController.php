<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi;

use Illuminate\Http\JsonResponse;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumThemesPageData;

/**
 * The tracker's theme colours, for the forum's matching styles: GET /plugins/xenforo/forum-api/themes
 */
final class ListForumThemesController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['themes' => ForumThemesPageData::call()]);
    }
}
