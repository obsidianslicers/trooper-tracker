<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Http\Controllers\Pages;

use App\Http\Controllers\PageController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use TroopTracker\Plugins\OfOurOwn\Messages\PageData\ListChaptersPageData;

/**
 * The novel's cover and table of contents.
 */
class ListChaptersController extends PageController
{
    public function __invoke(Request $request): View
    {
        $data = ListChaptersPageData::call(
            bookmark: $request->cookie(ShowChapterController::BOOKMARK_COOKIE),
        );

        $this->crumbs->add($data['title'] ?? __('of-our-own::novel.Novel'));

        return view('of-our-own::contents', $data);
    }
}
