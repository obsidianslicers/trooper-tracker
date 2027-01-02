<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadTitle;

/**
 * Puts the right prefix on every upcoming event's thread. Only the title and prefix are sent,
 * so the posts themselves aren't touched. The prefix IDs count as applied only when every thread
 * took them; otherwise the job is retried, and a later sync relabels again.
 */
class UpdateEventThreadPrefixesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(XenforoService $xenforo): void
    {
        $ids = ForumThreadPrefix::ids();

        if (!XenforoService::isConfigured() || array_filter($ids) === [])
        {
            return;
        }

        // Until every thread takes them, nothing counts as applied, so a failed run (forced or
        // not) leaves the next sync to relabel again
        Cache::forget(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE));
        $failed = 0;

        EventThread::query()
            ->with('event')
            ->whereNotNull(EventThread::THREAD_ID)
            ->whereHas('event', fn ($query) => $query->where(Event::EVENT_END, '>=', now()))
            ->chunkById(50, function ($threads) use ($xenforo, &$failed): void
            {
                foreach ($threads as $thread)
                {
                    $failed += $this->relabel($xenforo, $thread) ? 0 : 1;
                }
            });

        if ($failed > 0)
        {
            throw new RuntimeException("{$failed} event thread(s) could not be relabelled.");
        }

        Cache::forever(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE), $ids);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Gave up relabelling the event threads with their prefixes', [
            'message' => $e->getMessage(),
        ]);
    }

    /**
     * The forum answers OK but drops a prefix its forum doesn't allow (a thread moved out of the
     * event forums). Retrying can't fix that, so it's logged and the other threads carry on.
     */
    private function warnIfDropped(mixed $body, int $thread_id, int $prefix_id): void
    {
        $kept = is_array($body) ? ($body['thread']['prefix_id'] ?? null) : null;

        if ($kept === null || (int) $kept === $prefix_id)
        {
            return;
        }

        Log::warning('The forum did not keep an event thread\'s prefix', [
            'thread_id' => $thread_id,
            'prefix_id' => (int) $kept,
        ]);
    }

    /**
     * False when the forum couldn't take the new prefix. A thread deleted on the forum (404)
     * has nothing to relabel, so it doesn't count.
     */
    private function relabel(XenforoService $xenforo, EventThread $thread): bool
    {
        $prefix_id = ForumThreadPrefix::for($thread->event);

        if ($prefix_id === null || (int) $thread->thread_id <= 0)
        {
            return true;
        }

        try
        {
            $result = $xenforo->update_thread(
                (int) $thread->thread_id,
                ForumThreadTitle::for($thread->event),
                $prefix_id,
            );
            $status = $result['status'];
        }
        catch (Throwable $e)
        {
            $status = 0;
            Log::warning('Failed to relabel an event thread', [
                'thread_id' => $thread->thread_id,
                'message' => $e->getMessage(),
            ]);
        }

        if ($status === 404)
        {
            return true;
        }

        if ($status >= 200 && $status < 300)
        {
            $this->warnIfDropped($result['body'] ?? null, (int) $thread->thread_id, $prefix_id);

            return true;
        }

        if ($status !== 0)
        {
            Log::warning('Failed to relabel an event thread', [
                'thread_id' => $thread->thread_id,
                'status' => $status,
            ]);
        }

        return false;
    }
}
