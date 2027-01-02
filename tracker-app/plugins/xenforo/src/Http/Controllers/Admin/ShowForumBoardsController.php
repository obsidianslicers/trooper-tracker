<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\Admin;

use App\Http\Controllers\PageController;
use Illuminate\Contracts\View\View;
use TroopTracker\Plugins\Xenforo\Messages\PageData\ForumBoardsPageData;

/**
 * Command staff: event forum threads that should be in the archive, to move in one go.
 */
class ShowForumBoardsController extends PageController
{
    public function __invoke(): View
    {
        $this->crumbs->addRoute(__('admin.Command Staff'), 'admin.dashboard');
        $this->crumbs->add(__('xenforo::admin.Forum boards'));

        return view('xenforo::admin.forum-boards', ForumBoardsPageData::call());
    }
}
