<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Queries;

use App\Enums\EventTrooperStatus;
use App\Messages\Concerns\HasOrgCreditAnnotation;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperOrganization;
use App\Support\OneTroopPerDay;
use Hyperdrive\Message;
use Illuminate\Support\Collection;

/**
 * Query to find ATTENDED shifts with no visible "Credited To" organization.
 *
 * "Missing credit" is defined by what the service-record page actually renders
 * (see HasOrgCreditAnnotation), not merely whether the underlying DB columns are
 * null — a row can have a stored organization_id/costume_organization_ids that no
 * longer resolves to any org in the trooper's current organizations() list.
 *
 * @method static array{rows: Collection<int, array>, total: int} call(Trooper $actor, ?int $trooper_id = null, int $offset = 0)
 */
final class GetEventTroopersMissingCredit extends Message
{
    use HasOrgCreditAnnotation;

    /**
     * @param  Trooper  $actor  The moderator/administrator running the search.
     * @param  int|null  $trooper_id  Restrict results to a single trooper, when given.
     * @param  int  $offset  How many matching rows to skip, for "load more" pagination.
     */
    public function __construct(
        private readonly Trooper $actor,
        private readonly ?int $trooper_id = null,
        private readonly int $offset = 0,
    ) {}

    /**
     * Detecting which shifts are missing credit requires resolving every candidate trooper's
     * current credit (same cost regardless of pagination — there's no way to know who's missing
     * credit without checking). Building a row's display fields and options is comparatively
     * expensive (eligibleRootOrgsForAdmin() queries costume approvals per shift), so that part is
     * deferred until after slicing to the requested page — only rows actually being returned pay
     * that cost.
     *
     * @return array{rows: Collection<int, array>, total: int}
     */
    public function handle(): array
    {
        $pairs = $this->resolveCandidateTroopers($this->actor, $this->trooper_id)
            ->flatMap(fn (Trooper $trooper) => $this->missingPairsForTrooper($trooper))
            ->values();

        $total = $pairs->count();
        $page = $pairs->slice($this->offset, self::PAGE_SIZE)->values();

        $rows = $page
            ->groupBy(fn (array $pair) => $pair['trooper']->id)
            ->flatMap(fn (Collection $group) => $this->buildRowsForTrooper(
                $group->first()['trooper'],
                $group->map(fn (array $pair) => $pair['event_trooper']->id)->all(),
                $this->actor
            ))
            ->values();

        return ['rows' => $rows, 'total' => $total];
    }

    public const int PAGE_SIZE = 50;

    private function resolveCandidateTroopers(Trooper $actor, ?int $trooper_id): Collection
    {
        if ($trooper_id !== null)
        {
            return Trooper::where(Trooper::ID, $trooper_id)->get();
        }

        $query = Trooper::query()
            ->whereHas(
                'event_troopers',
                fn ($q) => $q->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED->value)
            );

        if (!$actor->is_administrator)
        {
            $query = $query->moderatedBy($actor);
        }

        return $query->orderBy(Trooper::DISPLAY_NAME)->get();
    }

    /**
     * Cheaply identifies which of a trooper's shifts are missing credit — no eager-loaded display
     * relations, no per-row eligibility queries. Just enough to know which event_trooper ids
     * belong on the final list.
     *
     * @return Collection<int, array{trooper: Trooper, event_trooper: EventTrooper}>
     */
    private function missingPairsForTrooper(Trooper $trooper): Collection
    {
        $event_troopers = EventTrooper::query()
            ->where(EventTrooper::TROOPER_ID, $trooper->id)
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED->value)
            ->when(OneTroopPerDay::isOn(), fn ($query) => $query->with(
                'event_shift:'.implode(',', [EventShift::ID, EventShift::EVENT_ID, EventShift::SHIFT_STARTS_AT])
            ))
            ->get();

        if ($event_troopers->isEmpty())
        {
            return collect();
        }

        $recent_shifts = $event_troopers->map(fn (EventTrooper $et) => (object) [
            'id' => $et->id,
            'event_trooper' => $et,
        ]);

        $candidate_orgs = $this->loadCandidateOrgs($recent_shifts);
        ['credited_ids_by_shift' => $credited_ids_by_shift] = $this->computeTroopCounts(
            $recent_shifts,
            $candidate_orgs
        );

        return $event_troopers
            ->filter(fn (EventTrooper $et) => empty($credited_ids_by_shift[$et->id] ?? []))
            ->map(fn (EventTrooper $et) => ['trooper' => $trooper, 'event_trooper' => $et])
            ->values();
    }

    /**
     * Builds full display rows for one trooper's slice of event_trooper ids — only called for
     * troopers represented in the current page.
     *
     * @param  array<int, int>  $event_trooper_ids
     * @return Collection<int, array>
     */
    private function buildRowsForTrooper(
        Trooper $trooper,
        array $event_trooper_ids,
        Trooper $actor
    ): Collection {
        $event_troopers = EventTrooper::with(['event_shift.event', 'costume'])
            ->whereIn(EventTrooper::ID, $event_trooper_ids)
            ->get();

        $organizations = $this->resolveTrooperOrganizations($trooper);
        $allowed_org_ids = $actor->resolveModeratorOrgIds();
        $trooper_has_no_club_membership = $organizations->isEmpty();
        $fallback_org_options = $this->resolveFallbackOrgOptions($organizations, $actor);

        return $event_troopers
            ->map(fn (EventTrooper $et) => $this->buildRow(
                $et,
                $trooper,
                $allowed_org_ids,
                $fallback_org_options,
                $trooper_has_no_club_membership
            ))
            ->values();
    }

    /** @return Collection<int, Organization> */
    private function resolveTrooperOrganizations(Trooper $trooper): Collection
    {
        return $trooper->organizations()
            ->wherePivotNull(TrooperOrganization::DELETED_AT)
            ->orderBy(Organization::NAME)
            ->get();
    }

    /**
     * Root/primary-club organizations to offer as a fallback when a shift has no automatically
     * eligible club: the clubs the trooper is currently a member of (tt_trooper_organizations),
     * bounded by the acting mod/admin's own authority via Organization::moderatedBy, same as
     * everywhere else in this feature.
     *
     * @param  Collection<int, Organization>  $organizations  The trooper's current clubs.
     * @return array<int, array{id: int, name: string}>
     */
    private function resolveFallbackOrgOptions(Collection $organizations, Trooper $actor): array
    {
        $root_org_ids = $organizations
            ->map(fn (Organization $org) => $org->getPrimaryClub()->id)
            ->unique()
            ->values()
            ->all();

        if (empty($root_org_ids))
        {
            return [];
        }

        $fallback_orgs = Organization::whereIn(Organization::ID, $root_org_ids)
            ->moderatedBy($actor)
            ->orderBy(Organization::NAME)
            ->get();

        return $this->mapOrgOptions($fallback_orgs);
    }

    private function buildRow(
        EventTrooper $event_trooper,
        Trooper $trooper,
        ?array $allowed_org_ids,
        array $fallback_org_options,
        bool $trooper_has_no_club_membership
    ): array {
        $org_options = $event_trooper->eligibleRootOrgsForAdmin(
            $allowed_org_ids,
            $event_trooper->costume
        );
        $has_orphaned_db_value = $event_trooper->organization_id !== null
            || !empty($event_trooper->costume_organization_ids);

        return [
            'event_trooper_id' => $event_trooper->id,
            'trooper_id' => $trooper->id,
            'trooper_name' => $trooper->display_name,
            'event_id' => $event_trooper->event_shift->event->id,
            'event_name' => $event_trooper->event_shift->event->name,
            'shift_label' => $event_trooper->event_shift->time_display,
            'shift_starts_at' => $event_trooper->event_shift->shift_starts_at?->toIso8601String(),
            'costume_name' => $event_trooper->costume?->name,
            'org_options' => $this->mapOrgOptions($org_options),
            'has_eligible_options' => $org_options->isNotEmpty(),
            'has_orphaned_db_value' => $has_orphaned_db_value,
            'fallback_org_options' => $org_options->isEmpty() ? $fallback_org_options : [],
            // Fallback options come from current memberships, so a trooper with none and no
            // eligible costume club has nothing to offer until they're added to a club.
            'trooper_has_no_club_membership' => $trooper_has_no_club_membership,
        ];
    }

    /** @param  Collection<int, Organization>  $organizations */
    private function mapOrgOptions(Collection $organizations): array
    {
        return $organizations
            ->map(fn (Organization $org) => ['id' => $org->id, 'name' => $org->name])
            ->values()
            ->all();
    }
}
