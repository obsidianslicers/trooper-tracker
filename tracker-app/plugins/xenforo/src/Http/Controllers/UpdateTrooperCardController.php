<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers;

use App\Enums\FlashType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\Commands\UpdateTrooperForumCard;

/**
 * Saves whether the signed-in trooper's card shows under their forum posts.
 */
class UpdateTrooperCardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        UpdateTrooperForumCard::call(show_card: $request->boolean('show_card'));

        FlashType::success(__('xenforo::account.Saved.'));

        return redirect()->route('account.xenforo.index');
    }
}
