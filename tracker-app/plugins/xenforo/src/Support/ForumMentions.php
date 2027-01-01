<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

/**
 * XenForo stores a mention as [USER=123]@Name[/USER] in the post's BB code.
 */
final class ForumMentions
{
    public const MAX_PER_POST = 25;

    /**
     * @return list<int> forum user ids, each once, at most MAX_PER_POST
     */
    public static function userIds(string $message): array
    {
        preg_match_all('/\[USER=(\d+)\]/i', $message, $matches);

        $ids = array_values(array_unique(array_map('intval', $matches[1])));

        return array_slice(array_values(array_filter($ids, fn (int $id): bool => $id > 0)), 0, self::MAX_PER_POST);
    }
}
