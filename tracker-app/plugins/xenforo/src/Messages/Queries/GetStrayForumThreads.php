<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Queries;

use App\Enums\EventStatus;
use App\Models\Event;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Enums\StrayThreadReason;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * Threads sitting in an event forum that don't belong there any more: ones no event links to, and
 * ones whose event is closed or cancelled. Sticky threads are left out.
 *
 * @method static array<int, array{thread_id:int, title:string, last_post_date:int, view_url:string, reason:StrayThreadReason, event:?Event}>|null call(int $event_forum_id)
 */
final class GetStrayForumThreads extends Message
{
    public function __construct(private readonly int $event_forum_id) {}

    /**
     * @return array<int, array{thread_id:int, title:string, last_post_date:int, view_url:string, reason:StrayThreadReason, event:?Event}>|null
     *                                                                                                                                          null when the forum can't be read
     */
    public function handle(XenforoService $xenforo): ?array
    {
        $threads = $xenforo->get_forum_threads($this->event_forum_id);

        if ($threads === null)
        {
            return null;
        }

        $links = EventThread::query()
            ->whereIn(EventThread::THREAD_ID, array_column($threads, 'thread_id'))
            ->with('event')
            ->get()
            ->keyBy(EventThread::THREAD_ID);

        $stray = [];

        foreach ($threads as $thread)
        {
            $event = $links[$thread['thread_id']]?->event ?? null;
            $reason = $this->reason($event);

            if ($reason !== null)
            {
                $stray[] = [
                    'thread_id' => $thread['thread_id'],
                    'title' => $thread['title'],
                    'last_post_date' => $thread['last_post_date'],
                    'view_url' => $thread['view_url'],
                    'reason' => $reason,
                    'event' => $event,
                ];
            }
        }

        return $stray;
    }

    private function reason(?Event $event): ?StrayThreadReason
    {
        return match (true)
        {
            $event === null => StrayThreadReason::NOT_LINKED,
            $event->status === EventStatus::CANCELLED => StrayThreadReason::CANCELLED,
            $event->status === EventStatus::CLOSED => StrayThreadReason::CLOSED,
            default => null,
        };
    }
}
