<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;

/**
 * Brings the forum's thread prefixes up to date after the plugin settings or the event forums
 * change, off the request because it calls the forum. Retried when the forum can't be reached.
 */
class SyncForumThreadPrefixesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  bool  $relabel  also relabel upcoming threads, e.g. ones already in a new event forum
     */
    public function __construct(public readonly bool $relabel = false) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function uniqueId(): string
    {
        return $this->relabel ? 'relabel' : 'sync';
    }

    public function handle(): void
    {
        SyncForumThreadPrefixes::call(relabel: $this->relabel);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Gave up setting up the forum thread prefixes', ['message' => $e->getMessage()]);
    }
}
