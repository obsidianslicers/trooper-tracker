<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Console;

use Illuminate\Console\Command;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

class SyncThreadPrefixesCommand extends Command
{
    protected $signature = 'xenforo:sync-thread-prefixes';

    protected $description = 'Get the event thread prefixes from the forum add-on and label upcoming event threads.';

    public function handle(): int
    {
        $synchronized = SyncForumThreadPrefixes::call();

        if (!ForumThreadPrefix::enabled())
        {
            $this->info('Thread prefixes are turned off in the plugin settings.');

            return self::SUCCESS;
        }

        if (!$synchronized)
        {
            $this->warn('The forum add-on gave no thread prefixes (it needs 1.3.1 or newer, or see the log). '
                .'Prefix IDs saved in the plugin settings are still used.');

            return self::FAILURE;
        }

        $this->info('Forum thread prefixes synchronized.');

        return self::SUCCESS;
    }
}
