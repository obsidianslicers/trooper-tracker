<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Queries;

use App\Models\EventType;
use App\Models\Organization;
use Hyperdrive\Message;
use Illuminate\Support\Collection;
use TroopTracker\Plugins\Xenforo\Models\EventTypeForum;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;

/**
 * Every forum that event threads open in, from the organizations' and event types' forum settings,
 * with the archive forum its threads move to and who uses it.
 *
 * @method static Collection<int, array{event_forum_id:int, archive_forum_id:?int, used_by:array<int, string>}> call()
 */
final class GetEventForums extends Message
{
    public function __construct() {}

    /**
     * @return Collection<int, array{event_forum_id:int, archive_forum_id:?int, used_by:array<int, string>}>
     */
    public function handle(): Collection
    {
        $organization_names = Organization::query()->pluck(Organization::NAME, 'id');
        $type_names = EventType::query()->pluck(EventType::NAME, 'id');

        $rows = OrganizationForum::query()
            ->whereNotNull(OrganizationForum::EVENT_FORUM_ID)
            ->get()
            ->map(fn (OrganizationForum $forum): array => [
                $forum->event_forum_id,
                $forum->archive_forum_id,
                (string) ($organization_names[$forum->organization_id] ?? ''),
            ])
            ->concat(EventTypeForum::query()
                ->whereNotNull(EventTypeForum::EVENT_FORUM_ID)
                ->get()
                ->map(fn (EventTypeForum $forum): array => [
                    $forum->event_forum_id,
                    $forum->archive_forum_id,
                    (string) ($type_names[$forum->event_type_id] ?? ''),
                ]));

        return $rows
            ->groupBy(fn (array $row): int => $row[0])
            ->map(fn (Collection $group, int $event_forum_id): array => [
                'event_forum_id' => $event_forum_id,
                'archive_forum_id' => $group->pluck(1)->filter()->first(),
                'used_by' => $group->pluck(2)->filter()->unique()->sort()->values()->all(),
            ])
            ->sortBy('event_forum_id')
            ->values();
    }
}
