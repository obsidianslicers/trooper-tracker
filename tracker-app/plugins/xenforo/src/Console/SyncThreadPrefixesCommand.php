<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Console;

use Illuminate\Console\Command;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;

class SyncThreadPrefixesCommand extends Command
{
    protected $signature = 'xenforo:sync-thread-prefixes';

    protected $description = 'Get the event thread prefixes from the forum add-on and label upcoming event threads.';

    public function handle(): int
    {
        SyncForumThreadPrefixes::call();
        $this->info('Forum thread prefixes synchronized.');

        return self::SUCCESS;
    }
}
