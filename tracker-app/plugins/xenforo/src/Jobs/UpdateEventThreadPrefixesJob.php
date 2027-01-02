<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadTitle;

/**
 * Puts the right prefix on every upcoming event's thread. Only the title and prefix are sent,
 * so the posts themselves aren't touched.
 */
class UpdateEventThreadPrefixesJob implements ShouldQueue
{
    use Queueable;

    public function handle(XenforoService $xenforo): void
    {
        if (!XenforoService::isConfigured())
        {
            return;
        }

        EventThread::query()
            ->with('event')
            ->whereNotNull(EventThread::THREAD_ID)
            ->whereHas('event', fn ($query) => $query->where(Event::EVENT_END, '>=', now()))
            ->chunkById(50, function ($threads) use ($xenforo): void
            {
                foreach ($threads as $thread)
                {
                    $prefix_id = ForumThreadPrefix::for($thread->event);

                    if ($prefix_id !== null)
                    {
                        $xenforo->update_thread(
                            (int) $thread->thread_id,
                            ForumThreadTitle::for($thread->event),
                            $prefix_id,
                        );
                    }
                }
            });
    }
}
