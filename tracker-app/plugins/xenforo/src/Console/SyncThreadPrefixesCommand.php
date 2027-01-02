<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Console;

use Illuminate\Console\Command;
use Throwable;
use TroopTracker\Plugins\Xenforo\Enums\ThreadPrefixSyncOutcome;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;

class SyncThreadPrefixesCommand extends Command
{
    protected $signature = 'xenforo:sync-thread-prefixes';

    protected $description = 'Get the event thread prefixes from the forum add-on and label upcoming event threads.';

    public function handle(): int
    {
        try
        {
            $outcome = SyncForumThreadPrefixes::call();
        }
        catch (Throwable $e)
        {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return match ($outcome)
        {
            ThreadPrefixSyncOutcome::SYNCED => $this->succeedWith('Forum thread prefixes synchronized.'),
            ThreadPrefixSyncOutcome::TURNED_OFF => $this->succeedWith('Thread prefixes are turned off in the plugin settings.'),
            ThreadPrefixSyncOutcome::NOT_CONNECTED => $this->failWith('The XenForo API is not set up.'),
            ThreadPrefixSyncOutcome::NO_EVENT_FORUMS => $this->failWith('No organization or event type has an event forum.'),
            ThreadPrefixSyncOutcome::ADDON_TOO_OLD => $this->failWith('The forum add-on gave no thread prefixes '
                .'(it needs 1.3.1 or newer). Prefix IDs saved in the plugin settings are still used.'),
        };
    }

    private function succeedWith(string $message): int
    {
        $this->info($message);

        return self::SUCCESS;
    }

    private function failWith(string $message): int
    {
        $this->warn($message);

        return self::FAILURE;
    }
}
