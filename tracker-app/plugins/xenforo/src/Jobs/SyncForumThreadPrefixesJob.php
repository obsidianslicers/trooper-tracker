<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;

/**
 * Brings the forum's thread prefixes up to date after the plugin settings or the event forums
 * change, off the request because it calls the forum.
 */
class SyncForumThreadPrefixesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        SyncForumThreadPrefixes::call();
    }
}
