<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetEventForums;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetStrayForumThreads;

/**
 * The Forum boards page: each event forum and the threads in it that belong in the archive.
 *
 * @method static array call()
 */
final class ForumBoardsPageData extends Message
{
    public function __construct() {}

    public function handle(): array
    {
        return [
            'forums' => GetEventForums::call()->map(fn (array $forum): array => $forum + [
                'threads' => GetStrayForumThreads::call(event_forum_id: $forum['event_forum_id']),
            ])->all(),
            'forum_url' => rtrim((string) config('plugins.xenforo.base_url'), '/'),
        ];
    }
}
