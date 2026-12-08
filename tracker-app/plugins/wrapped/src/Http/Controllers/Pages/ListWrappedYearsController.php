<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Http\Controllers\Pages;

use App\Http\Controllers\PageController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Wrapped\Messages\PageData\ListWrappedYearsPageData;

/**
 * Every year the trooper can watch their Wrapped for.
 */
class ListWrappedYearsController extends PageController
{
    public function __invoke(Request $request): View
    {
        $this->crumbs->add(__('wrapped::wrapped.Wrapped'));

        return view('wrapped::index', ListWrappedYearsPageData::call(trooper: $request->user()));
    }
}
