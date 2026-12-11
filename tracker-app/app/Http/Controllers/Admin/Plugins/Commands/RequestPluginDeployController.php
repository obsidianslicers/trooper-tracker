<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Plugins\Commands;

use App\Enums\FlashType;
use App\Http\Controllers\Controller;
use App\Messages\Plugins\Commands\RequestPluginDeploy;
use Illuminate\Http\RedirectResponse;

class RequestPluginDeployController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        RequestPluginDeploy::call();

        FlashType::success(__('admin.Plugin changes will deploy within a minute.'));

        return redirect()->route('admin.plugins.index');
    }
}
