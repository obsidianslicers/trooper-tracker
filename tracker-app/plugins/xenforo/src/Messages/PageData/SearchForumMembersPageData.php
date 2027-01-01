<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\PageData;

use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Messages\Resources\ForumMemberResource;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * Up to 8 forum members whose username starts with what a trooper typed after @ in the reply box.
 *
 * @method static array<int, array<string, mixed>> call(string $q)
 */
final class SearchForumMembersPageData extends Message
{
    private const LIMIT = 8;

    public function __construct(private readonly string $q) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(XenforoService $xenforo): array
    {
        return array_map(
            fn (array $user): array => (new ForumMemberResource($user))->resolve(),
            array_slice($xenforo->find_users($this->q), 0, self::LIMIT),
        );
    }
}
