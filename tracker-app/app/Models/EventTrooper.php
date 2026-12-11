<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Base\EventTrooper as BaseEventTrooper;
use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasCreditVerification;
use App\Models\Concerns\HasObserver;
use App\Models\Concerns\HasTrooperStamps;
use App\Models\Scopes\HasEventTrooperScopes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;

/**
 * Represents a trooper's participation in an event shift.
 *
 * This model tracks individual trooper assignments to specific event shifts,
 * including their costume selection, attendance status, handler designation,
 * and participation details. It serves as the junction between troopers,
 * events, and event shifts.
 */
class EventTrooper extends BaseEventTrooper
{
    use HasAuditTrail;
    use HasCreditVerification;
    use HasEventTrooperScopes;
    use HasFactory;
    use HasObserver;
    use HasTrooperStamps;

    /**
     * Define the model attributes should be audited for changes.
     *
     * @return array<int, string> Array of attribute names to audit.
     */
    protected function audits(): array
    {
        return [
            self::STATUS,
            self::COSTUME_ID,
            self::COSTUME_ORGANIZATION_IDS,
            self::REQUESTED_ORGANIZATION_IDS,
            self::ORGANIZATION_ID,
        ];
    }

    /**
     * Get a human-readable label for the trooper.
     *
     * @return string The label representing the trooper.
     */
    public function getAuditLabel(): string
    {
        return $this->event_shift->event->name.' ('.$this->event_shift->time_display.')';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string> Map of attribute names to cast types.
     */
    protected function casts(): array
    {
        return array_merge($this->casts, [
            self::STATUS => EventTrooperStatus::class,
        ]);
    }

    /**
     * Get the backup costume for this event trooper assignment.
     *
     * @return BelongsTo Backup costume relation.
     */
    public function backup_costume(): BelongsTo
    {
        return $this->belongsTo(Costume::class, self::BACKUP_COSTUME_ID);
    }

    /**
     * Get the trooper who added this event trooper assignment.
     *
     * @return BelongsTo Adding trooper relation.
     */
    public function added_by_trooper(): BelongsTo
    {
        return $this->belongsTo(Trooper::class, self::ADDED_BY_TROOPER_ID);
    }

    /**
     * The open request for credit this sign-up holds, when the trooper asked for credit for a
     * troop they never signed up for. A sign-up holds at most one at a time.
     */
    public function pending_troop_correction(): HasOne
    {
        return $this->hasOne(TroopCorrection::class)->pending();
    }

    /**
     * Check if the trooper attended the event.
     *
     * @return bool True when status is ATTENDED.
     */
    public function getAttendedAttribute(): bool
    {
        return $this->status === EventTrooperStatus::ATTENDED;
    }

    /**
     * Check if the trooper is on stand-by for the event.
     *
     * @return bool True when status is STAND_BY.
     */
    public function getIsStandByAttribute(): bool
    {
        return $this->status === EventTrooperStatus::STAND_BY;
    }

    /**
     * Retrieves available costume options for this event trooper assignment.
     *
     * Returns costumes keyed by costume ID and valued by costume name.
     * The result is filtered by eligible organizations for the shift.
     *
     * @return array<int|string, string>
     */
    public function getCostumes(): array
    {
        return $this->event_shift->costumeOptionsFor($this->trooper, $this->organization_id, $this->id);
    }

    /**
     * Check if the trooper is going to the event.
     *
     * @return bool True when status is GOING.
     */
    public function intendsToGo(): bool
    {
        /** @var EventTrooperStatus $this->status */
        return $this->status->intendsToGo();
    }

    public function isEligibleForAttendance(): bool
    {
        return $this->status !== EventTrooperStatus::CANCELLED;
    }

    /**
     * Determines whether this assignment still needs a costume decision before
     * it can hold a GOING spot.
     *
     * Handlers never need a costume. Everyone else must either pick a real
     * costume or explicitly mark themselves as attending without one — leaving
     * both undecided is what keeps an assignment in PENDING.
     *
     * @return bool True when a costume decision is still required.
     */
    public function needsCostumeBeforeGoing(): bool
    {
        return !$this->is_handler
            && $this->costume_id === null
            && !$this->is_attending_without_costume
            && $this->event_shift->event->requiresCostume();
    }

    /**
     * Statuses that "Made It" / "Missed It" can be pressed from: not answered yet, or answered
     * and still open to a change of mind. A troop sent for verification waits for a moderator.
     */
    public const ATTENDANCE_ANSWERABLE_STATUSES = [
        EventTrooperStatus::GOING,
        EventTrooperStatus::TENTATIVE,
        EventTrooperStatus::ATTENDED,
        EventTrooperStatus::UNABLE_TO_ATTEND,
    ];

    /**
     * Determines whether "Made It" / "Missed It" can be pressed for this assignment.
     *
     * Only once the shift has closed and ended, while the event allows trooper status updates
     * (its grace period), for the trooper's own sign-up (or one they added or are guardian of)
     * or for a moderator of the event, and only from an answerable status.
     *
     * @param  Trooper  $actor  The trooper attempting the update
     * @param  bool  $moderates_event  Whether the actor moderates the event's organization
     * @return bool True if the answer can be recorded
     */
    public function canMarkAttendance(Trooper $actor, bool $moderates_event = false): bool
    {
        $shift = $this->event_shift;

        return in_array($this->status, self::ATTENDANCE_ANSWERABLE_STATUSES, true)
            && $shift->is_closed
            && $shift->shift_ends_at->isPast()
            && $shift->event->can_update_trooper_status
            && ($moderates_event || $this->hasOwnership($actor));
    }

    /**
     * Check whether the actor may use an attendance link for this assignment: the trooper, whoever
     * added them, their guardian, or a moderator of the event. Unlike canMarkAttendance(), this
     * says nothing about the shift's state; ConfirmShiftAttendance reports that to the person.
     */
    public function isAttendanceLinkUsableBy(Trooper $actor, bool $moderates_event = false): bool
    {
        return $moderates_event || $this->hasOwnership($actor);
    }

    /**
     * Check if the status for this event trooper assignment can be updated.
     *
     * Status can be updated if the shift is open and the trooper has ownership.
     * If changing from a non-going status, the shift must not be at capacity.
     *
     * @param  Trooper  $actor  The trooper attempting the update
     * @return bool True if the status can be updated
     */
    public function canUpdateStatus(Trooper $actor): bool
    {
        if ($this->event_shift->is_open && $this->hasOwnership($actor))
        {
            //  if they aren't going (ie cancelled, or tenative),
            //  and it's full they can't set to something else
            if ($this->status != EventTrooperStatus::GOING)
            {
                //  if re-activating a cancelled friend, check the adder's friend limit
                if ($this->status === EventTrooperStatus::CANCELLED && $this->added_by_trooper_id !== null)
                {
                    $friends_allowed = $this->event_shift->event->friends_allowed;

                    if ($friends_allowed !== null)
                    {
                        $active_friends = $this->event_shift->event_troopers()
                            ->where(self::ADDED_BY_TROOPER_ID, $this->added_by_trooper_id)
                            ->where(self::STATUS, '!=', EventTrooperStatus::CANCELLED)
                            ->count();

                        if ($active_friends >= $friends_allowed)
                        {
                            return false;
                        }
                    }
                }

                if (
                    $this->event_shift_station_id !== null
                    && $this->event_shift->stationMaxed($this->event_shift_station_id, $this->id)
                ) {
                    return false;
                }

                if ($this->is_handler)
                {
                    if ($this->event_shift->handlersMaxed())
                    {
                        return false;
                    }

                    if ($this->organization_id !== null && $this->event_shift->orgTroopersMaxed($this->organization_id, true))
                    {
                        return false;
                    }

                    return true;
                }

                if ($this->event_shift->troopersMaxed())
                {
                    return false;
                }

                if ($this->organization_id !== null && $this->event_shift->orgTroopersMaxed($this->organization_id, false))
                {
                    return false;
                }

                return true;
            }

            return true;
        }

        return false;
    }

    /**
     * Determines whether the costume can be updated for this assignment.
     *
     * On manual-selection events, once a trooper has been approved (status GOING),
     * only a moderator may change their costume — self-service updates are locked.
     * Otherwise, costume updates are allowed when the shift is open and the caller
     * has ownership, or during grace period when the shift is closed and status is GOING.
     *
     * @param  Trooper  $actor  The trooper attempting the update
     * @return bool True if the costume can be updated
     */
    public function canUpdateCostume(Trooper $actor): bool
    {
        if ($this->event_shift->event->status === EventStatus::MANUAL_SELECTION
            && $this->status === EventTrooperStatus::GOING)
        {
            return false;
        }

        if ($this->event_shift->is_open)
        {
            return $this->hasOwnership($actor);
        }

        if ($this->event_shift->is_closed && $this->event_shift->event->is_within_grace_period)
        {
            //  answering Made It doesn't lock the costume: it's when troopers notice a wrong one
            $may_fix = $this->intendsToGo() || $this->status === EventTrooperStatus::ATTENDED;

            if ($may_fix && $this->hasOwnership($actor))
            {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether the assignment can be cancelled by the given trooper.
     *
     * @param  Trooper  $actor  The trooper attempting cancellation.
     * @return bool True when the shift is open and the actor has ownership.
     */
    public function canCancel(Trooper $actor): bool
    {
        return $this->event_shift->is_open && $this->hasOwnership($actor);
    }

    /**
     * Determines whether the given trooper can put this cancelled sign-up back on the shift.
     *
     * @param  Trooper  $actor  The trooper reinstating the sign-up.
     * @return bool True when status is CANCELLED, shift is open, and actor has ownership.
     */
    public function canReinstate(Trooper $actor): bool
    {
        return $this->status === EventTrooperStatus::CANCELLED
            && $this->event_shift->is_open
            && $this->hasOwnership($actor);
    }

    /**
     * Check if a trooper has ownership of this event trooper assignment.
     *
     * A trooper has ownership if they are the assigned trooper or the one who added the assignment.
     *
     * @param  Trooper  $actor  The trooper to check
     * @return bool True if the trooper has ownership
     */
    private function hasOwnership(Trooper $actor): bool
    {
        if ($this->trooper_id == $actor->id || $this->added_by_trooper_id == $actor->id)
        {
            return true;
        }

        return $this->trooper->guardian_id === $actor->id;
    }

    /**
     * Build the shift-complete URL with an encrypted attendance status token.
     *
     * @param  EventTrooperStatus  $status  The attendance status to submit.
     * @return string The URL for attendance confirmation.
     */
    public function getAttendanceUrl(EventTrooperStatus $status): string
    {
        return route('events.shift-complete', ['event_trooper' => $this, 'status' => Crypt::encryptString($status->value)]);
    }

    /**
     * Returns organizations eligible to receive troop credit for this shift.
     *
     * @return Collection<int, Organization>
     */
    public function getEligibleCreditOrganizations(): Collection
    {
        // Credit eligibility always queries live data — never the stored costume_organization_ids,
        // which can be narrowed by admin edits or capacity tracking and would hide eligible clubs.
        $this->loadMissing('costume');
        if ($this->costume_id === null || $this->costume?->countsAsHandler())
        {
            return $this->memberOrgsQuery()->get();
        }

        $approved_ids = $this->costume->approvedOrgIdsForTrooper($this->trooper_id);
        if (!empty($approved_ids))
        {
            $member_orgs = $this->memberOrgsQuery()->get();

            return Organization::findMany($approved_ids)
                ->filter(function ($approved_org) use ($member_orgs)
                {
                    return $member_orgs->contains(function ($member_org) use ($approved_org)
                    {
                        return str_starts_with($member_org->node_path, $approved_org->node_path)
                            || str_starts_with($approved_org->node_path, $member_org->node_path);
                    });
                })
                ->values();
        }

        return $this->memberOrgsQuery()->get();
    }

    /**
     * Returns unique top-level organizations for eligible troop credit.
     *
     * @return Collection<int, Organization> Unique primary-club organizations.
     */
    public function getEligibleCreditParentOrganizations(): Collection
    {
        return $this->getEligibleCreditOrganizations()
            ->map(fn ($org) => $org->getPrimaryClub())
            ->unique('id')
            ->values();
    }

    private function memberOrgsQuery(): Builder
    {
        return Organization::whereIn(Organization::ID, $this->trooper->activeAssignmentOrganizationIds());
    }

    /**
     * Returns root (primary-club) organization IDs where the trooper has this costume approved.
     *
     * Uses the in-memory trooper_costumes and organizations collections to avoid extra queries.
     *
     * @return array<int, int>
     */
    public function rootOrgIdsForCostume(int $costume_id): array
    {
        $organization_ids = $this->trooper->trooper_costumes
            ->filter(fn ($tc) => (int) $tc->organization_costume->costume_id === $costume_id)
            ->map(fn ($tc) => (int) $tc->organization_costume->organization_id)
            ->unique()
            ->values()
            ->all();

        $root_by_id = Organization::rootIdsById(collect($organization_ids));

        return collect($organization_ids)
            ->map(fn ($id) => $root_by_id[$id] ?? $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Maps selected top-level organization IDs to eligible child organization IDs.
     *
     * @param  array<int, int>  $parent_org_ids  Selected primary-club organization IDs.
     * @return array<int, int> Eligible child organization IDs for those primary clubs.
     */
    public function childOrgIdsForSelectedParents(array $parent_org_ids): array
    {
        return $this->getEligibleCreditOrganizations()
            ->filter(fn ($org) => in_array($org->getPrimaryClub()->id, $parent_org_ids, true))
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * Returns unique top-level organization names receiving troop credit.
     *
     * @return array<int, string> Sorted unique primary-club names.
     */
    public function getCreditedRootOrgNames(): array
    {
        $ids = $this->creditedOrgIds();

        if (empty($ids))
        {
            return [];
        }

        return Organization::whereIn('id', $ids)
            ->get()
            ->map(fn ($org) => $org->getPrimaryClub()->name)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Adds the clubs this row is already credited to (including clubs the trooper has since
     * left) to a set of admin credit options, so stored credit stays visible and ticked.
     *
     * @param  Collection<int, Organization>  $org_options
     * @return Collection<int, Organization>
     */
    public function withCreditedRootOrgOptions(Collection $org_options): Collection
    {
        $missing_ids = array_diff(
            $this->creditedRootOrgIds(),
            $org_options->pluck(Organization::ID)->all()
        );

        if (empty($missing_ids))
        {
            return $org_options;
        }

        return $org_options->concat(Organization::findMany($missing_ids))
            ->sortBy(Organization::NAME)
            ->values();
    }

    /**
     * Returns root org IDs pre-checked for the credit org form.
     *
     * Maps costume_organization_ids (or organization_id as fallback) to their
     * top-level (primary-club) IDs for use as checkbox defaults.
     *
     * @return array<int, int>
     */
    public function creditedRootOrgIds(): array
    {
        $ids = $this->creditedOrgIds();
        $root_by_id = Organization::rootIdsById(collect($ids));

        return collect($ids)
            ->map(fn ($id) => $root_by_id[$id] ?? $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Organization ids this row is credited to: costume_organization_ids, falling back to the
     * legacy single organization_id.
     *
     * @return array<int, int>
     */
    public function creditedOrgIds(): array
    {
        return !empty($this->costume_organization_ids)
            ? $this->costume_organization_ids
            : array_values(array_filter([$this->organization_id]));
    }

    /**
     * Returns eligible top-level organizations for the admin roster UI.
     *
     * For non-handler costumes: orgs where the trooper has the costume approved.
     * For handler costumes or no costume: derives from the trooper's memberships.
     * Always filtered to `$allowed_org_ids` when the acting user is a moderator.
     *
     * @param  array<int>|null  $allowed_org_ids  Null means no restriction (admin).
     * @return Collection<int, Organization>
     */
    public function eligibleRootOrgsForAdmin(?array $allowed_org_ids, ?Costume $costume = null): Collection
    {
        if ($costume !== null && !$costume->countsAsHandler())
        {
            $root_ids = $this->rootOrgIdsForCostume($costume->id);
            $root_ids = $this->filterAccessibleRootOrgIds($root_ids, $allowed_org_ids);

            return Organization::whereIn('id', $root_ids)
                ->orderBy(Organization::NAME)
                ->get()
                ->values();
        }

        $root_orgs = Organization::whereIn(Organization::ID, $this->trooper->activeAssignmentOrganizationIds())
            ->get()
            ->map(fn ($org) => $org->getPrimaryClub())
            ->unique('id')
            ->values();

        $accessible_root_ids = $this->filterAccessibleRootOrgIds(
            $root_orgs->pluck('id')->all(),
            $allowed_org_ids
        );

        return $root_orgs->whereIn('id', $accessible_root_ids)->values();
    }

    /**
     * Restrict top-level club IDs to the clubs containing a moderator's scoped organizations.
     *
     * @param  array<int>  $root_org_ids
     * @param  array<int>|null  $allowed_org_ids  Null means no restriction (admin).
     * @return array<int>
     */
    public function filterAccessibleRootOrgIds(array $root_org_ids, ?array $allowed_org_ids): array
    {
        if ($allowed_org_ids === null)
        {
            return array_values($root_org_ids);
        }

        $allowed_root_ids = Organization::rootIdsFor(collect($allowed_org_ids))->all();

        return array_values(array_intersect($root_org_ids, $allowed_root_ids));
    }

    /**
     * Resolve the effective organization for capacity-limit purposes.
     *
     * Returns the explicit organization_id if set. Otherwise infers it from
     * costume_organization_ids: if the costume belongs to exactly one per-org-limited
     * organization on this event, that org is returned. Used so that per-org limits
     * apply even when the trooper never explicitly chose an organization.
     *
     * @param  Event  $event  Event context used to inspect per-organization limits.
     * @return int|null Effective organization ID, or null when it is ambiguous.
     */
    public function effectiveOrgId(Event $event): ?int
    {
        if ($this->organization_id !== null)
        {
            return $this->organization_id;
        }

        $costume_org_ids = $this->costume_organization_ids ?? [];

        if (empty($costume_org_ids))
        {
            return null;
        }

        $event->loadMissing('event_organizations');

        $limited_org_ids = $event->event_organizations
            ->filter(fn ($eo) => $eo->troopers_allowed !== null || $eo->handlers_allowed !== null)
            ->pluck(EventOrganization::ORGANIZATION_ID)
            ->all();

        $matches = array_intersect($costume_org_ids, $limited_org_ids);

        return count($matches) === 1 ? reset($matches) : null;
    }
}
