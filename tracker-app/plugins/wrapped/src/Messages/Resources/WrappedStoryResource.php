<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Resources;

use App\Enums\AchievementType;
use App\Models\Organization;
use App\Models\TrooperAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;

/**
 * What the story player (resources/svelte/WrappedStory.svelte) reads: the kept numbers, with
 * names of months, days and milestones put into the reader's language.
 *
 * @mixin Wrapped
 */
class WrappedStoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stats = $this->resource->stats;

        return [
            'year' => $this->resource->year,
            'trooper_name' => $this->resource->trooper->display_name,
            'tracker_name' => config('app.name'),
            'troops' => $stats['troops'],
            'hours' => $stats['hours'],
            'funds' => $stats['funds'],
            'charities' => $stats['charities'],
            'months' => $this->months($stats['months']),
            'busiest_month' => $this->busiestMonth($stats['months']),
            'month_streak' => $this->longestStreak($stats['months']),
            'favorite_weekday' => $this->favoriteWeekday($stats['weekdays']),
            'first_troop' => $this->troop($stats['first_troop']),
            'last_troop' => $this->troop($stats['last_troop']),
            'costumes' => $stats['costumes'],
            'handler_troops' => $stats['handler_troops'],
            'event_types' => $stats['event_types'],
            'biggest_troop' => $this->biggestTroop($stats['biggest_troop']),
            'squad' => $this->squad($stats['squad']),
            'milestones' => $this->milestones($stats['milestones']),
            'awards' => $stats['awards'],
            'photos' => $stats['photos'],
            'standing' => $this->standing($stats['standing']),
            'garrison' => $stats['garrison'],
        ];
    }

    /**
     * Photos come from this site (DownloadSquadPhotoController), so the video can draw them.
     *
     * @param  list<array{name: string, troops: int, photo?: string|null}>  $squad
     * @return list<array{name: string, troops: int, photo: string|null}>
     */
    private function squad(array $squad): array
    {
        return array_map(fn (array $member, int $index): array => [
            'name' => $member['name'],
            'troops' => $member['troops'],
            'photo' => empty($member['photo']) ? null : route('plugins.wrapped.squad.photo', [
                'year' => $this->resource->year,
                'member' => $index,
            ], false),
        ], $squad, array_keys($squad));
    }

    /**
     * @param  array{event: string, date: string, troopers: int}|null  $troop
     * @return array{event: string, date: string, troopers: int}|null
     */
    private function biggestTroop(?array $troop): ?array
    {
        return $troop === null ? null : $this->troop($troop) + ['troopers' => $troop['troopers']];
    }

    /**
     * @param  list<int>  $months
     * @return list<array{label: string, troops: int}>
     */
    private function months(array $months): array
    {
        return array_map(fn (int $troops, int $index): array => [
            'label' => $this->month($index)->localFormat('M'),
            'troops' => $troops,
        ], $months, array_keys($months));
    }

    /**
     * @param  list<int>  $months
     * @return array{label: string, troops: int}|null
     */
    private function busiestMonth(array $months): ?array
    {
        $troops = max($months);

        return $troops === 0 ? null : [
            'label' => $this->month((int) array_search($troops, $months, true))
                ->translatedFormat('F'),
            'troops' => $troops,
        ];
    }

    /**
     * The most months in a row with at least one troop.
     *
     * @param  list<int>  $months
     */
    private function longestStreak(array $months): int
    {
        $longest = 0;
        $run = 0;

        foreach ($months as $troops)
        {
            $run = $troops > 0 ? $run + 1 : 0;
            $longest = max($longest, $run);
        }

        return $longest;
    }

    /**
     * @param  list<int>  $weekdays  Monday first.
     * @return array{label: string, troops: int}|null
     */
    private function favoriteWeekday(array $weekdays): ?array
    {
        $troops = max($weekdays);

        // 2024-01-01 was a Monday.
        return $troops === 0 ? null : [
            'label' => CarbonImmutable::create(2024, 1, 1)
                ->addDays((int) array_search($troops, $weekdays, true))
                ->translatedFormat('l'),
            'troops' => $troops,
        ];
    }

    /**
     * @param  array{event: string, date: string}|null  $troop
     * @return array{event: string, date: string}|null
     */
    private function troop(?array $troop): ?array
    {
        return $troop === null ? null : [
            'event' => $troop['event'],
            'date' => CarbonImmutable::parse($troop['date'])->localFormat('M j, Y'),
        ];
    }

    /**
     * @param  list<array{type: string, organization_id: int|null}>  $milestones
     * @return list<array{description: string, icon: string}>
     */
    private function milestones(array $milestones): array
    {
        $clubs = Organization::query()
            ->whereIn(Organization::ID, array_filter(array_column($milestones, 'organization_id')))
            ->get([Organization::ID, Organization::NAME, Organization::SYNCHRONIZER])
            ->keyBy(Organization::ID);

        return collect($milestones)
            ->map(fn (array $milestone): ?array => $this->milestone($milestone, $clubs->all()))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Named the way the service record names it.
     *
     * @param  array{type: string, organization_id: int|null}  $milestone
     * @param  array<int, Organization>  $clubs
     * @return array{description: string, icon: string}|null
     */
    private function milestone(array $milestone, array $clubs): ?array
    {
        $type = AchievementType::tryFrom($milestone['type']);

        if ($type === null)
        {
            return null;
        }

        $achievement = (new TrooperAchievement)
            ->forceFill([
                TrooperAchievement::TYPE => $type,
                TrooperAchievement::ORGANIZATION_ID => $milestone['organization_id'],
            ])
            ->setRelation('organization', $clubs[$milestone['organization_id']] ?? null);

        return [
            'description' => $achievement->display_description,
            'icon' => $type->toIcon(),
        ];
    }

    /**
     * @param  array{rank: int, troopers: int}  $standing
     * @return array{rank: int, troopers: int, top_percent: int}
     */
    private function standing(array $standing): array
    {
        $troopers = max($standing['troopers'], 1);

        return $standing + [
            'top_percent' => max(1, (int) ceil($standing['rank'] / $troopers * 100)),
        ];
    }

    private function month(int $index): CarbonImmutable
    {
        return CarbonImmutable::create($this->resource->year, $index + 1, 1);
    }
}
