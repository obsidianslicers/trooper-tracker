<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Costumes\Commands;

use App\Enums\FlashType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costumes\Commands\AssignCostumeFaceCharacterRequest;
use App\Messages\Costumes\Commands\AssignCostumeFaceCharacter;
use Illuminate\Http\RedirectResponse;

/**
 * Tags the costumes ticked on the costume list as one face character, or clears their tag, then
 * goes back to the same page of the list.
 */
class AssignCostumeFaceCharacterController extends Controller
{
    public function __invoke(AssignCostumeFaceCharacterRequest $request): RedirectResponse
    {
        $face_character = $request->validated('face_character');

        $count = AssignCostumeFaceCharacter::call(
            costume_ids: $request->validated('costume_ids'),
            face_character: $face_character,
        );

        FlashType::success($face_character === null
            ? trans_choice('admin.Cleared the face character of :count costume.|Cleared the face character of :count costumes.', $count)
            : trans_choice('admin.Set :count costume to :character.|Set :count costumes to :character.', $count, [
                'character' => $face_character,
            ]));

        return redirect()->back();
    }
}
