<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Http\Controllers\Pages;

use App\Http\Controllers\PageController;
use Illuminate\Contracts\View\View;
use TroopTracker\Plugins\Assistant\Messages\PageData\AssistantUsagePageData;

/**
 * Command staff: what Ask costs and what members thought of its answers.
 */
class ShowAssistantUsageController extends PageController
{
    public function __invoke(): View
    {
        $this->crumbs->addRoute('Command Staff', 'admin.dashboard');
        $this->crumbs->add(__('assistant::assistant.Ask'));

        return view('assistant::admin.usage', AssistantUsagePageData::call());
    }
}
