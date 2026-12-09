<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Wrapped\Messages\PageData\ShowWrappedPageData;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * One year's story as JSON, for playing it over the page the trooper is on.
 */
class ShowWrappedStoryController extends Controller
{
    public function __invoke(Request $request, WrappedSeason $season, int $year): JsonResponse
    {
        abort_unless($year >= 2000 && $season->isOpen($year, viewer: $request->user()), 404);

        $page = ShowWrappedPageData::call(trooper: $request->user(), year: $year);
        abort_if($page['player'] === null, 404);

        return response()->json($page['player']);
    }
}
