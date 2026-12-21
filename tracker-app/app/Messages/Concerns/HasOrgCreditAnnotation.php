<?php

declare(strict_types=1);

namespace App\Messages\Concerns;

use App\Enums\EventTrooperStatus;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Support\OneTroopPerDay;
use Illuminate\Support\Collection;

/**
 * Resolves which club(s) each attended shift was credited to.
 *
 * Credit is historical: it resolves from the credited organization's place in the org tree
 * (its root club), never from the trooper's current memberships. A trooper who later leaves
 * a club keeps every troop that was credited to it.
 */
trait HasOrgCreditAnnotation
{
    private function loadCandidateOrgs(Collection $recent_shifts): Collection
    {
        $candidate_org_ids = $recent_shifts->flatMap(function ($shift)
        {
            if (!$shift->event_trooper)
            {
                return [];
            }

            return $shift->event_trooper->creditedOrgIds();
        })->unique()->values()->toArray();

        return $candidate_org_ids
            ? Organization::whereIn(Organization::ID, $candidate_org_ids)
                ->get([Organization::ID, Organization::NODE_PATH])
                ->keyBy(Organization::ID)
            : collect();
    }

    /**
     * Counts and credited ids are both expressed as root club ids.
     *
     * @return array{
     *     troop_counts: array<int, int>,
     *     credited_ids_by_shift: array<int, array<int, int>>
     * }
     */
    private function computeTroopCounts(
        Collection $recent_shifts,
        Collection $candidate_orgs
    ): array {
        $troop_counts = [];
        $credited_ids_by_shift = [];
        $repeat_ids = $this->markSameDayRepeats($recent_shifts);

        foreach ($recent_shifts as $shift)
        {
            if ($shift->event_trooper?->status !== EventTrooperStatus::ATTENDED)
            {
                continue;
            }

            $credited_ids = $this->resolveCreditedRootOrgIds(
                $shift->event_trooper,
                $candidate_orgs
            );

            $is_counted = (!isset($shift->event) || $shift->event->isCounted())
                && !isset($repeat_ids[$shift->event_trooper->id]);

            foreach ($is_counted ? $credited_ids : [] as $org_id)
            {
                $troop_counts[$org_id] = ($troop_counts[$org_id] ?? 0) + 1;
            }
            $credited_ids_by_shift[$shift->id] = $credited_ids;
        }

        return ['troop_counts' => $troop_counts, 'credited_ids_by_shift' => $credited_ids_by_shift];
    }

    /**
     * Flags each sign-up that didn't add a troop under "one troop per day"
     * (`is_same_day_repeat`, for the view) and returns their ids.
     *
     * @return array<int, true> Keyed by event trooper id.
     */
    private function markSameDayRepeats(Collection $recent_shifts): array
    {
        //  the service record passes shifts; the missing-credits list passes plain rows whose
        //  sign-ups carry their own event_shift
        $event_troopers = $recent_shifts
            ->filter(fn ($shift) => $shift->event_trooper !== null)
            ->map(fn ($shift) => $shift instanceof EventShift
                ? $shift->event_trooper->setRelation('event_shift', $shift)
                : $shift->event_trooper);

        $repeat_ids = OneTroopPerDay::repeatIds($event_troopers);

        foreach ($event_troopers as $et)
        {
            $et->is_same_day_repeat = isset($repeat_ids[$et->id]);
        }

        return $repeat_ids;
    }

    /**
     * Maps a shift's credited orgs to their distinct root club ids. Same rule as
     * Organization::rootIdsFor, applied to the already-loaded candidate orgs to avoid a query
     * per shift.
     *
     * @return array<int, int>
     */
    private function resolveCreditedRootOrgIds(EventTrooper $et, Collection $candidate_orgs): array
    {
        return collect($et->creditedOrgIds())
            ->map(fn ($id) => $candidate_orgs->get($id)?->node_path)
            ->filter()
            ->map(fn ($np) => Organization::rootIdFromPath($np))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, string>  $root_org_names  Root club names keyed by id.
     */
    private function annotateShiftsWithCreditedOrgNames(
        Collection $recent_shifts,
        array $credited_ids_by_shift,
        Collection $root_org_names
    ): void {
        foreach ($recent_shifts as $shift)
        {
            $et = $shift->event_trooper;
            if (!$et)
            {
                continue;
            }

            // Always initialize so the view can safely check this property on any shift
            $et->credited_org_names = collect($credited_ids_by_shift[$shift->id] ?? [])
                ->map(fn ($id) => $root_org_names[$id] ?? null)
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();
        }
    }
}
