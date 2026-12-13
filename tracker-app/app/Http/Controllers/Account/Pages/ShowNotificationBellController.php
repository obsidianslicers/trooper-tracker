<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account\Pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * The navbar's notification bell on its own, so an open page can keep it current
 * (resources/js/notification-bell.js). The bell is Blade on every page, Inertia ones included,
 * so the page swaps in this same partial rather than rebuilding it from JSON.
 * NavbarNotificationsComposer supplies its data, as on a full page load.
 */
class ShowNotificationBellController extends Controller
{
    public function __invoke(): Response
    {
        return response()
            ->view('partials.inc.navbar-notifications')
            ->header('Cache-Control', 'no-store');
    }
}
