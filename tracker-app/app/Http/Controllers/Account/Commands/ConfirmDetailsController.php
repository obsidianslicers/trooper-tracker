<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account\Commands;

use App\Http\Controllers\Controller;
use App\Messages\Troopers\Commands\ConfirmTrooperDetails;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The "Looks right" button on the account page's "Check your details" card.
 */
class ConfirmDetailsController extends Controller
{
    public function __invoke(Request $request): InertiaResponse
    {
        ConfirmTrooperDetails::call(trooper: $request->user());

        return Inertia::render('account/Index');
    }
}
