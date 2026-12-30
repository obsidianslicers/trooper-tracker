<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Queries;

use App\Enums\AchievementType;
use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Messages\Concerns\HasEventDisplayAssembler;
use App\Messages\Concerns\HasOrgCreditAnnotation;
use App\Models\AwardTrooper;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventUpload;
use App\Models\Organization;
use App\Models\OrganizationCostume;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperCostume;
use App\Models\TrooperDonation;
use App\Models\TrooperOrganization;
use Hyperdrive\Message;
use Illuminate\Support\Collection;

/**
 * Query to retrieve a trooper's complete service record.
 *
 * Returns comprehensive service data including organizations, costumes,
 * service summary (shifts, hours, rank, funds, milestones), upcoming and
 * recent event shifts, donations, and awards received.
 *
 * @method static array call(int $trooper_id)
 */
final class GetTrooperServiceRecord extends Message
{
    use HasEventDisplayAssembler;
    use HasOrgCreditAnnotation;

    /**
     * Create a new query instance.
     *
     * @param  int  $trooper_id  The ID of the trooper whose service record to retrieve
     */
    public function __construct(
        private readonly int $trooper_id
    ) {}

    public function handle(): array
    {
        $this->bootHasEventDisplayAssembler();

        $trooper = Trooper::with([
            'trooper_achievements' => fn ($query) => $query->withoutRepeats()
                ->with(['organization' => fn ($club) => $club->withTrashed()]),
        ])->findOrFail($this->trooper_id);

        $recent_shifts = $this->getRecentEventShifts($trooper);

        return [
            'trooper' => $trooper,
            'trooper_organizations' => $this->getOrganizations($trooper),
            'club_troop_counts' => $this->getClubTroopCounts($recent_shifts),
            'tagged_uploads' => $this->getTaggedUploads($trooper),
            'service_summary' => $this->getServiceSummary($trooper),
            'upcoming_shifts' => $this->getUpcomingEventShifts($trooper),
            'recent_shifts' => $recent_shifts,
            'pending_confirmation_shifts' => $this->getPendingConfirmationEventShifts($trooper),
            'all_donations' => $this->getAllDonations($trooper),
            'awards' => $this->getAwards($trooper),
        ];
    }

    private function getOrganizations(Trooper $trooper): Collection
    {
        $organizations = $trooper->organizations()
            ->wherePivotNull(TrooperOrganization::DELETED_AT)
            ->orderBy(Organization::NAME)
            ->get();

        $assignments = $trooper->trooper_assignments()
            ->with('organization')
            ->where(TrooperAssignment::IS_MEMBER, true)
            ->get();

        foreach ($organizations as $organization)
        {
            foreach ($assignments as $assignment)
            {
                if (str_starts_with($assignment->organization->node_path, $organization->node_path))
                {
                    $organization->assignment = $assignment;
                }
            }
        }

        return $organizations;
    }

    /**
     * Per-club troop counts, including clubs the trooper has since left, and annotates each
     * recent shift with the club names it was credited to.
     *
     * @return Collection<int, Organization> Root clubs with a `troop_count` attribute.
     */
    private function getClubTroopCounts(Collection $recent_shifts): Collection
    {
        $candidate_orgs = $this->loadCandidateOrgs($recent_shifts);
        ['troop_counts' => $troop_counts, 'credited_ids_by_shift' => $credited_ids_by_shift]
            = $this->computeTroopCounts($recent_shifts, $candidate_orgs);

        $clubs = empty($troop_counts)
            ? collect()
            : Organization::whereIn(Organization::ID, array_keys($troop_counts))
                ->orderBy(Organization::NAME)
                ->get();

        $this->annotateShiftsWithCreditedOrgNames(
            $recent_shifts,
            $credited_ids_by_shift,
            $clubs->pluck(Organization::NAME, Organization::ID)
        );

        return $clubs->each(fn (Organization $org) => $org->troop_count = $troop_counts[$org->id]);
    }

    private function getTaggedUploads(Trooper $trooper): Collection
    {
        return EventUpload::byTrooper($trooper->id)->get();
    }

    private function getServiceSummary(Trooper $trooper): array
    {
        return [
            'total_shifts' => $trooper->getAchievementValue(AchievementType::TROOPER_SHIFTS),
            'total_hours' => $trooper->getAchievementValue(AchievementType::VOLUNTEER_HOURS),
            'rank' => $trooper->getAchievementValue(AchievementType::TROOPER_RANK),
            'rank_title' => $trooper->getTitleByTrooperRank(),
            'rank_theme' => $trooper->getRankTheme(),
            'direct_funds' => $trooper->getAchievementValue(AchievementType::DIRECT_FUNDS),
            'indirect_funds' => $trooper->getAchievementValue(AchievementType::INDIRECT_FUNDS),
            'milestones' => $this->buildEarnedMilestones($trooper),
            'donation_months' => $trooper->getAchievementValue(AchievementType::DONATION_MONTHS),
            'total_donated' => $trooper->getAchievementValue(AchievementType::TOTAL_DONATED) ?? $this->computeTotalDonated($trooper),
        ];
    }

    private function buildEarnedMilestones(Trooper $trooper): array
    {
        return $trooper->trooper_achievements
            ->filter(fn ($achievement) => $achievement->type->isMilestone() && (bool) $achievement->value)
            ->sortBy(fn ($achievement) => sprintf(
                '%02d|%s|%06d',
                $achievement->display_group_order,
                $achievement->display_group_key,
                999999 - $achievement->display_order,
            ))
            ->map(fn ($achievement) => [
                'type' => $achievement->type,
                'title' => $achievement->type->toTitle($achievement->ribbon),
                'description' => $achievement->display_description,
                'icon' => $achievement->type->toIcon(),
                'ribbon' => $achievement->ribbon,
                'club_id' => $achievement->organization_id,
                'club' => $achievement->isClubScoped() ? $achievement->organization->name : null,
                'is_earned' => true,
            ])
            ->values()
            ->toArray();
    }

    private function getUpcomingEventShifts(Trooper $trooper): Collection
    {
        $shifts = EventShift::with($this->buildEventShiftRelations())
            ->byTrooper($trooper->id, false)
            ->where(EventShift::SHIFT_STARTS_AT, '>', now()->subYear(1))
            ->orderBy(EventShift::SHIFT_STARTS_AT)
            ->get();

        $shifts->each(fn ($shift) => $this->transformEventShift($shift));
        $shifts->each(fn ($shift) => $shift->event_trooper = $shift->event_troopers->first());

        return $shifts;
    }

    private function getPendingConfirmationEventShifts(Trooper $trooper): Collection
    {
        $event_trooper_filter = function ($query) use ($trooper)
        {
            $query->where(EventTrooper::TROOPER_ID, $trooper->id)
                ->whereIn(EventTrooper::STATUS, EventTrooperStatus::intentToGoArray());
        };

        $with = $this->buildEventShiftRelations();
        $with['event_troopers'] = function ($query) use ($event_trooper_filter)
        {
            $event_trooper_filter($query);
            $query->with('costume');
        };

        $shifts = EventShift::with($with)
            ->where(EventShift::STATUS, EventStatus::CLOSED)
            ->where(EventShift::SHIFT_ENDS_AT, '<=', now())
            ->where(EventShift::SHIFT_ENDS_AT, '>', now()->subDays(30))
            ->whereHas('event_troopers', $event_trooper_filter)
            ->orderByDesc(EventShift::SHIFT_STARTS_AT)
            ->get();

        $shifts->each(fn ($shift) => $this->transformEventShift($shift));
        $shifts->each(fn ($shift) => $shift->event_trooper = $shift->event_troopers->first());

        return $shifts;
    }

    private function getRecentEventShifts(Trooper $trooper): Collection
    {
        $shifts = EventShift::with($this->buildEventShiftRelations())
            ->byTrooper($trooper->id, true)
            ->where(EventShift::SHIFT_ENDS_AT, '<=', now())
            ->orderByDesc(EventShift::SHIFT_STARTS_AT)
            ->get();

        $shifts->each(fn ($shift) => $this->transformEventShift($shift));
        $shifts->each(fn ($shift) => $shift->event_trooper = $shift->event_troopers->first());

        return $shifts;
    }

    private function getAllDonations(Trooper $trooper): Collection
    {
        return TrooperDonation::byTrooper($trooper->id)
            ->orderByDesc(TrooperDonation::CREATED_AT)
            ->get();
    }

    // Fallback for troopers whose TOTAL_DONATED achievement has not yet been calculated.
    private function computeTotalDonated(Trooper $trooper): float
    {
        return (float) TrooperDonation::byTrooper($trooper->id)->sum(TrooperDonation::AMOUNT);
    }

    private function getAwards(Trooper $trooper): Collection
    {
        return AwardTrooper::byTrooper($trooper->id)->get();
    }

    private function buildEventShiftRelations(): array
    {
        return array_merge([
            'event.organization',
            'event.event_type',
            'event:'.implode(',', [Event::ID, Event::NAME, Event::ORGANIZATION_ID, Event::EVENT_TYPE_ID]),
        ], $this->buildTrooperCostumeRelations());
    }

    private function buildTrooperCostumeRelations(): array
    {
        return [
            'event_troopers.trooper:'.implode(',', [Trooper::ID, Trooper::DISPLAY_NAME]),
            'event_troopers.trooper.trooper_costumes:'.implode(',', [
                TrooperCostume::ID, TrooperCostume::TROOPER_ID, TrooperCostume::ORGANIZATION_COSTUME_ID,
            ]),
            'event_troopers.trooper.trooper_costumes.organization_costume:'.implode(',', [
                OrganizationCostume::ID, OrganizationCostume::COSTUME_ID, OrganizationCostume::ORGANIZATION_ID,
            ]),
            'event_troopers.costume:'.implode(',', [Costume::ID, Costume::NAME]),
            'event_troopers.costume.organization_costumes:'.implode(',', [
                OrganizationCostume::ID, OrganizationCostume::COSTUME_ID, OrganizationCostume::ORGANIZATION_ID,
            ]),
            'event_troopers.backup_costume:'.implode(',', [Costume::ID, Costume::NAME]),
            'event_troopers.backup_costume.organization_costumes:'.implode(',', [
                OrganizationCostume::ID, OrganizationCostume::COSTUME_ID, OrganizationCostume::ORGANIZATION_ID,
            ]),
        ];
    }
}
