<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Http\Controllers\Pages;

use App\Http\Controllers\PageController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Wrapped\Messages\PageData\ShowWrappedPageData;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * Plays one year's Wrapped. A year only opens near its end (WrappedSeason).
 */
class ShowWrappedController extends PageController
{
    public function __invoke(Request $request, WrappedSeason $season, int $year): View
    {
        abort_unless($year >= 2000 && $season->isOpen($year, viewer: $request->user()), 404);

        $this->crumbs->addRoute(__('wrapped::wrapped.Wrapped'), 'plugins.wrapped.index');
        $this->crumbs->add((string) $year);

        $page = ShowWrappedPageData::call(trooper: $request->user(), year: $year);

        return view('wrapped::show', $page);
    }
}
