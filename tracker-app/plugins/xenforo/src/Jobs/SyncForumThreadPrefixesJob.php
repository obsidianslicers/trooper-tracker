<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

/**
 * Brings the forum's thread prefixes up to date after the plugin settings or the event forums
 * change, off the request because it calls the forum.
 */
class SyncForumThreadPrefixesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * @param  bool  $relabel  also relabel upcoming threads, e.g. ones already in a new event forum
     */
    public function __construct(public readonly bool $relabel = false) {}

    public function uniqueId(): string
    {
        return $this->relabel ? 'relabel' : 'sync';
    }

    public function handle(): void
    {
        if (SyncForumThreadPrefixes::call() && $this->relabel && ForumThreadPrefix::configured())
        {
            dispatch(new UpdateEventThreadPrefixesJob);
        }
    }
}
