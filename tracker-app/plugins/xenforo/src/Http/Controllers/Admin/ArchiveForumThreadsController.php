<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers\Admin;

use App\Enums\FlashType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use TroopTracker\Plugins\Xenforo\Messages\Commands\ArchiveForumThreads;

/**
 * Moves the threads picked on the Forum boards page to their forum's archive.
 */
class ArchiveForumThreadsController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_forum_id' => ['required', 'integer', 'min:1'],
            'thread_ids' => ['required', 'array', 'min:1', 'max:500'],
            'thread_ids.*' => ['integer', 'min:1'],
        ]);

        $result = ArchiveForumThreads::call(
            event_forum_id: (int) $validated['event_forum_id'],
            thread_ids: array_map('intval', $validated['thread_ids']),
        );

        if ($result['moved'] > 0)
        {
            FlashType::success(trans_choice(
                'xenforo::admin.Moved :count thread to the archive.|Moved :count threads to the archive.',
                $result['moved'],
            ));
        }

        if ($result['failed'] > 0)
        {
            FlashType::danger(trans_choice(
                'xenforo::admin.:count thread could not be moved.|:count threads could not be moved.',
                $result['failed'],
            ));
        }

        return redirect()->route('plugins.xenforo.admin.forum-boards.index');
    }
}
