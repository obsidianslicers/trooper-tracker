<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Commands;

use Hyperdrive\Message;
use Illuminate\Support\Facades\Log;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetEventForums;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetStrayForumThreads;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * Moves threads out of an event forum into its archive forum. Only threads that are still stray
 * (no event links them, or the event is closed or cancelled) move, so a thread of an open event
 * stays put whatever is asked.
 *
 * @method static array{moved:int, failed:int} call(int $event_forum_id, array $thread_ids)
 */
final class ArchiveForumThreads extends Message
{
    /**
     * @param  array<int, int>  $thread_ids
     */
    public function __construct(
        private readonly int $event_forum_id,
        private readonly array $thread_ids,
    ) {}

    /**
     * @return array{moved:int, failed:int}
     */
    public function handle(XenforoService $xenforo): array
    {
        $archive_forum_id = GetEventForums::call()
            ->firstWhere('event_forum_id', $this->event_forum_id)['archive_forum_id'] ?? null;
        $stray = GetStrayForumThreads::call(event_forum_id: $this->event_forum_id) ?? [];

        $wanted = array_map('intval', $this->thread_ids);
        $to_move = array_values(array_intersect(array_column($stray, 'thread_id'), $wanted));

        if ($archive_forum_id === null)
        {
            return ['moved' => 0, 'failed' => count($wanted)];
        }

        $moved = 0;

        foreach ($to_move as $thread_id)
        {
            $status = (int) ($xenforo->move_thread($thread_id, $archive_forum_id)['status'] ?? 0);

            if ($status >= 200 && $status < 300)
            {
                $moved++;

                continue;
            }

            Log::warning('Failed to move a stray XenForo thread to the archive', [
                'thread_id' => $thread_id,
                'event_forum_id' => $this->event_forum_id,
                'archive_forum_id' => $archive_forum_id,
                'status' => $status,
            ]);
        }

        return ['moved' => $moved, 'failed' => count($wanted) - $moved];
    }
}
