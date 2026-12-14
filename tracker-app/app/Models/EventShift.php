<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EventGuestStatus;
use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Enums\MembershipRole;
use App\Enums\SignUpRefusal;
use App\Models\Base\EventShift as BaseEventShift;
use App\Models\Casts\MoneyCast;
use App\Models\Casts\SanitizeHtmlCast;
use App\Models\Concerns\HasObserver;
use App\Models\Concerns\HasTrooperStamps;
use App\Models\Scopes\HasEventShiftScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\CalendarLinks\Link;

/**
 * Represents a specific time shift within an event.
 *
 * Events can be divided into multiple shifts with different start and end times.
 * Each shift tracks its own trooper assignments, capacity limits, and status.
 * This allows for better management of events that span multiple time periods
 * or require different groups of participants.
 */
class EventShift extends BaseEventShift
{
    use HasEventShiftScopes;
    use HasFactory;
    use HasObserver;
    use HasTrooperStamps;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts()
    {
        return array_merge($this->casts, [
            self::STATUS => EventStatus::class,
            self::CHARITY_DIRECT_FUNDS => MoneyCast::class,
            self::CHARITY_INDIRECT_FUNDS => MoneyCast::class,
            self::CHARITY_NAME => SanitizeHtmlCast::class,
            self::CHARITY_NOTES => SanitizeHtmlCast::class,
        ]);
    }

    /**
     * Check if the shift is open for sign-ups.
     *
     * A shift is open if both the parent event is open and the shift status is OPEN.
     *
     * @return bool True if the shift is open
     */
    public function getEffectiveCharityHoursAttribute(): int
    {
        return $this->charity_hours ?? (int) $this->shift_starts_at->diffInHours($this->shift_ends_at);
    }

    public function getIsOpenAttribute(): bool
    {
        if (!$this->event->is_open)
        {
            return false;
        }
        return in_array($this->status, [EventStatus::OPEN, EventStatus::MANUAL_SELECTION], true);
    }

    /**
     * Check if the shift is open for sign-ups.
     *
     * A shift is open if both the parent event is open and the shift status is CLOSED.
     *
     * @return bool True if the shift is closed
     */
    public function getIsClosedAttribute(): bool
    {
        if ($this->event->is_closed)
        {
            return true;
        }
        return $this->status === EventStatus::CLOSED;
    }

    /**
     * Check if the shift sign-ups are locked.
     *
     * A shift is locked if either the parent event is locked or the shift status is SIGN_UP_LOCKED.
     *
     * @return bool True if the shift is locked
     */
    public function getIsLockedAttribute(): bool
    {
        if ($this->event->is_locked)
        {
            return true;
        }
        return $this->status === EventStatus::SIGN_UP_LOCKED;
    }

    public function activeStations(): HasMany
    {
        return $this->event_shift_stations()
            ->orderBy(EventShiftStation::SEQUENCE)
            ->orderBy(EventShiftStation::NAME);
    }

    public function usesStations(): bool
    {
        if (!$this->relationLoaded('event_shift_stations'))
        {
            return $this->event_shift_stations()->exists();
        }

        return $this->event_shift_stations->isNotEmpty();
    }

    /**
     * A station choice is valid when the shift has no stations, or the given
     * id belongs to one of this shift's stations.
     */
    public function isValidStationChoice(?int $event_shift_station_id): bool
    {
        if (!$this->usesStations())
        {
            return true;
        }

        return $event_shift_station_id !== null
            && $this->event_shift_stations->contains(EventShiftStation::ID, $event_shift_station_id);
    }

    public function stationMaxed(int $event_shift_station_id, ?int $excluding_event_trooper_id = null, bool $lock = false): bool
    {
        if ($lock)
        {
            $station = $this->event_shift_stations()->lockForUpdate()->find($event_shift_station_id);
        }
        else
        {
            $station = $this->event_shift_stations->firstWhere(EventShiftStation::ID, $event_shift_station_id)
                ?? $this->event_shift_stations()->find($event_shift_station_id);
        }

        if ($station === null)
        {
            return true;
        }

        return !$station->hasRoom($excluding_event_trooper_id, $lock);
    }

    /**
     * Get a formatted display string for the shift time.
     *
     * Format: "Sat - Oct 03, 2026 - 2:00pm - 4:00pm"
     *
     * @return string The formatted time display
     */
    public function getTimeDisplayAttribute(): string
    {
        //Sat - Oct 03, 2026 - 2:00pm - 4:00pm
        return $this->full_date_display . ' - ' .
            $this->shift_starts_at->localFormat('g:ia') . ' - ' .
            $this->shift_ends_at->localFormat('g:ia');
    }

    /**
     * Get a formatted date display string for the shift.
     *
     * Format: "Sat - Oct 03, 2026"
     *
     * @return string
     */
    public function getFullDateDisplayAttribute(): string
    {
        //Sat - Oct 03, 2026 
        return $this->shift_starts_at->localFormat('D') . ' - ' .
            $this->shift_starts_at->localFormat('M d, Y');
    }

    /**
     * Get a compact formatted time display string for the shift.
     *
     * Format: "2-4pm" or "11am-1pm"
     *
     * @return string
     */
    public function getCompactTimeDisplayAttribute(): string
    {
        $start = $this->shift_starts_at;
        $end = $this->shift_ends_at;

        // Check if we need to show 'am/pm' on the start time
        // If start and end are both 'pm', we only show it on the end for brevity
        $startFormat = ($start->format('a') === $end->format('a')) ? 'g' : 'ga';

        // Remove :00 from times to keep it tight (e.g., 2:00pm becomes 2pm)
        $start_time = str_replace(':00', '', $start->localFormat($startFormat));
        $end_time = str_replace(':00', '', $end->localFormat('ga'));

        return $start_time . '-' . $end_time;
    }

    /**
     * Get a formatted label of who is going to this shift, hiding zero counts.
     *
     * Returns parts joined by " · ", e.g. "5 troopers · 2 handlers · 1 guest".
     * Returns an empty string when no one is going.
     *
     * @return string
     */
    public function getGoingLabelAttribute(): string
    {
        $parts = array_filter([
            $this->formatCount((int) $this->event_troopers_count, 'trooper', 'troopers'),
            $this->formatCount((int) $this->event_handlers_count, 'handler', 'handlers'),
            $this->formatCount((int) $this->event_guests_count, 'guest', 'guests'),
        ]);

        return implode(' · ', $parts);
    }

    private function formatCount(int $count, string $singular, string $plural): ?string
    {
        if ($count === 0)
        {
            return null;
        }

        return $count . ' ' . ($count === 1 ? $singular : $plural);
    }

    /**
     * Get a shortened formatted display string for the shift time.
     *
     * Format: "10/03 - 2:00pm - 4:00pm"
     *
     * @return string The shortened time display
     */
    public function getShortTimeDisplayAttribute(): string
    {
        //10/03 - 2:00pm - 4:00pm
        return $this->shift_starts_at->localFormat('m/d - g:ia') . ' - ' .
            $this->shift_ends_at->localFormat('g:ia');
    }

    /**
     * Check if the trooper capacity for this shift is full.
     *
     * @return bool True if the number of signed up troopers meets or exceeds the allowed limit
     */
    public function troopersMaxed(bool $lock = false): bool
    {
        $troopers_allowed = $this->event->troopers_allowed;

        if ($troopers_allowed === null)
        {
            return false;
        }

        $query = $this->event_troopers()->troopers();

        if ($lock)
        {
            $query->lockForUpdate();
        }

        $troopers_signed_up = $query->count();

        return $troopers_signed_up >= $troopers_allowed;
    }

    /**
     * Check if the per-organization trooper or handler capacity for this shift is full.
     *
     * @param int $organization_id The top-level organization ID to check
     * @param bool $is_handler Whether to check handler slots instead of trooper slots
     * @return bool True if the org's count meets or exceeds its allowed limit
     */
    public function orgTroopersMaxed(int $organization_id, bool $is_handler = false, bool $lock = false): bool
    {
        $event_org = $this->event->event_organizations
            ->firstWhere(EventOrganization::ORGANIZATION_ID, $organization_id);

        if ($event_org === null)
        {
            return false;
        }

        $limit = $is_handler ? $event_org->handlers_allowed : $event_org->troopers_allowed;

        if ($limit === null)
        {
            return false;
        }

        $query = $this->event_troopers()
            ->where(EventTrooper::IS_HANDLER, $is_handler)
            ->where(EventTrooper::STATUS, EventTrooperStatus::GOING)
            ->where(function ($q) use ($organization_id)
            {
                $q->where(EventTrooper::ORGANIZATION_ID, $organization_id)
                    ->orWhere(function ($q2) use ($organization_id)
                    {
                        $q2->whereNull(EventTrooper::ORGANIZATION_ID)
                            ->whereJsonContains(EventTrooper::COSTUME_ORGANIZATION_IDS, $organization_id);
                    });
            });

        if ($lock)
        {
            $query->lockForUpdate();
        }

        $count = $query->count();

        return $count >= $limit;
    }

    /**
     * Check if the handler capacity for this shift is full.
     *
     * @return bool True if the number of signed up handlers meets or exceeds the allowed limit
     */
    public function handlersMaxed(bool $lock = false): bool
    {
        $handlers_allowed = $this->event->handlers_allowed;

        if ($handlers_allowed === null)
        {
            return false;
        }

        $query = $this->event_troopers()->handlers();

        if ($lock)
        {
            $query->lockForUpdate();
        }

        $handlers_signed_up = $query->count();

        return $handlers_signed_up >= $handlers_allowed;
    }

    /**
     * The costumes a trooper can pick for this shift, keyed by costume ID, with Handler and
     * Command Staff last. Handler members only get the Handler costume.
     *
     * @param  int|null  $organization_id  The organization they're trooping for, when the event has per-organization limits.
     * @param  int|null  $excluding_event_trooper_id  Their own sign-up, left out of the per-organization capacity counts.
     * @return array<int, string>
     */
    public function costumeOptionsFor(Trooper $trooper, ?int $organization_id = null, ?int $excluding_event_trooper_id = null): array
    {
        if ($trooper->membership_role === MembershipRole::HANDLER)
        {
            return Costume::where('name', Costume::HANDLER)->pluck('name', 'id')->toArray();
        }

        $organization_ids = $organization_id !== null
            ? collect([$organization_id])
            : $this->event->event_organizations()->pluckCanAttend($this, $excluding_event_trooper_id);

        return Costume::forTrooper($trooper->id, $organization_ids)
            ->pluck('name', 'id')
            ->sortBy(fn ($name) => match ($name)
            {
                Costume::COMMAND_STAFF => 2,
                Costume::HANDLER => 1,
                default => 0,
            })
            ->toArray();
    }

    /**
     * The costume to preselect on the Sign Up form: the one they last signed up in, when
     * it's still an option; otherwise their only costume, when they have just one.
     *
     * @param  array<int, string>  $costume_options  From costumeOptionsFor().
     */
    public function defaultCostumeIdFor(Trooper $trooper, array $costume_options): ?int
    {
        $recent_costume_ids = EventTrooper::query()
            ->where(EventTrooper::TROOPER_ID, $trooper->id)
            ->whereNotNull(EventTrooper::COSTUME_ID)
            ->orderByDesc(EventTrooper::SIGNED_UP_AT)
            ->limit(20)
            ->pluck(EventTrooper::COSTUME_ID);

        $last_used = $recent_costume_ids->first(fn ($costume_id) => array_key_exists($costume_id, $costume_options));

        if ($last_used !== null)
        {
            return (int) $last_used;
        }

        $own_costumes = array_diff($costume_options, [Costume::COMMAND_STAFF, Costume::HANDLER]);

        if (count($own_costumes) === 1)
        {
            return (int) array_key_first($own_costumes);
        }

        if (count($costume_options) === 1)
        {
            return (int) array_key_first($costume_options);
        }

        return null;
    }

    /**
     * The trooper's own sign-up on this shift, whatever its status, or null.
     *
     * @param Trooper $trooper The trooper to look up
     * @return EventTrooper|null Their sign-up
     */
    public function signUpFor(Trooper $trooper): ?EventTrooper
    {
        return $this->event_troopers->firstWhere(EventTrooper::TROOPER_ID, $trooper->id);
    }

    /**
     * Check if a specific trooper is signed up for this shift.
     *
     * @param Trooper $trooper The trooper to check
     * @return bool True if the trooper is signed up
     */
    public function isSignedUp(Trooper $trooper): bool
    {
        return $this->signUpFor($trooper) !== null;
    }

    /**
     * Trooper spots still open on this shift, counted from the loaded roster the way
     * troopersMaxed() counts them (going, not handlers): null when the event has no limit.
     *
     * @return int|null The spots left, or null for no limit
     */
    public function trooperSpotsLeft(): ?int
    {
        $troopers_allowed = $this->event->troopers_allowed;

        if ($troopers_allowed === null)
        {
            return null;
        }

        $going = $this->event_troopers
            ->filter(fn (EventTrooper $event_trooper) => $event_trooper->status === EventTrooperStatus::GOING && !$event_trooper->is_handler)
            ->count();

        return max(0, $troopers_allowed - $going);
    }

    /**
     * How many sign-ups are waiting on stand-by, from the loaded roster.
     *
     * @return int The stand-by count
     */
    public function standByCount(): int
    {
        return $this->event_troopers
            ->filter(fn (EventTrooper $event_trooper) => $event_trooper->status === EventTrooperStatus::STAND_BY)
            ->count();
    }

    private function hasTrooperSignedUp(int $trooper_id): bool
    {
        return $this->event_troopers->where(EventTrooper::TROOPER_ID, $trooper_id)->isNotEmpty();
    }

    /**
     * Check if a specific trooper is going to this shift.
     *
     * @param Trooper $trooper The trooper to check
     * @return bool True if the trooper is going
     */
    public function isGoing(Trooper $trooper): bool
    {
        // we assume event_troopers relationship is loaded for the UI's sake
        return $this->event_troopers
            ->where(EventTrooper::TROOPER_ID, $trooper->id)
            ->whereIn(EventTrooper::STATUS, EventTrooperStatus::intentToGoArray())
            ->isNotEmpty();
    }

    /**
     * Check if a trooper can sign up for this shift: see signUpRefusal().
     *
     * @param Trooper $trooper The trooper attempting to sign up
     * @param bool $require_own_mission_brief_ack Whether $trooper must have personally
     *   acknowledged the mission brief. Set to false when a friend is being added by
     *   someone who has already acknowledged it on the event.
     * @return bool True if the trooper can sign up
     */
    public function canSignUp(Trooper $trooper, bool $require_own_mission_brief_ack = true): bool
    {
        return $this->signUpRefusal($trooper, $require_own_mission_brief_ack) === null;
    }

    /**
     * Why a trooper can't sign up for this shift, or null when they can.
     *
     * The shift must be open; the mission brief acknowledged when the event requires it; a minor
     * needs a club that can attend to accept minors, and their guardian on the shift; they can't
     * already be on it; and when the event sets shifts_allowed, they must have fewer shifts on
     * the event than that.
     *
     * @param Trooper $trooper The trooper attempting to sign up
     * @param bool $require_own_mission_brief_ack Whether $trooper must have personally
     *   acknowledged the mission brief. Set to false when a friend is being added by
     *   someone who has already acknowledged it on the event.
     */
    public function signUpRefusal(
        Trooper $trooper,
        bool $require_own_mission_brief_ack = true,
    ): ?SignUpRefusal {
        if (!$this->is_open)
        {
            return SignUpRefusal::SHIFT_NOT_OPEN;
        }

        if ($require_own_mission_brief_ack && $this->isMissingMissionBriefAck($trooper))
        {
            return SignUpRefusal::MISSION_BRIEF_NOT_ACKNOWLEDGED;
        }

        if ($trooper->is_minor)
        {
            if ($this->event->minorCannotAttend())
            {
                return SignUpRefusal::MINORS_NOT_ALLOWED;
            }

            if (!$this->isGuardianAttending($trooper))
            {
                return SignUpRefusal::GUARDIAN_NOT_SIGNED_UP;
            }
        }

        if ($this->isSignedUp($trooper))
        {
            return SignUpRefusal::ALREADY_SIGNED_UP;
        }

        return $this->hasReachedShiftLimit($trooper) ? SignUpRefusal::SHIFT_LIMIT_REACHED : null;
    }

    private function isMissingMissionBriefAck(Trooper $trooper): bool
    {
        return $this->event->require_mission_brief_ack
            && !$this->event->hasMissionBriefAcknowledgementFor($trooper);
    }

    private function hasReachedShiftLimit(Trooper $trooper): bool
    {
        return $this->event->shifts_allowed !== null
            && $this->event->getShiftCountFor($trooper) >= $this->event->shifts_allowed;
    }

    /**
     * Check if a guardian is attending this shift for a minor trooper.
     *
     * @param Trooper $trooper The minor trooper to check
     * @return bool True if the guardian is attending
     */
    private function isGuardianAttending(Trooper $trooper): bool
    {
        if ($trooper->is_minor)
        {
            return $this->hasTrooperSignedUp($trooper->guardian_id);
        }

        return false;
    }

    /**
     * Check if a trooper can sign up a friend for this shift.
     *
     * A trooper can sign up a friend if the shift is open and they are already signed up.
     *
     * @param Trooper $trooper The trooper attempting to sign up a friend
     * @return bool True if the trooper can sign up a friend
     */
    public function canSignUpTrooper(Trooper $trooper): bool
    {
        if ($this->is_open)
        {
            if ($this->event->require_mission_brief_ack && !$this->event->hasMissionBriefAcknowledgementFor($trooper))
            {
                return false;
            }

            if ($this->isGoing($trooper))
            {
                return $this->hasRemainingFriendSlots($trooper);
            }
        }

        return false;
    }

    /**
     * Check if there are remaining friend slots for a trooper on this shift.
     *
     * Returns true if friends_allowed is null (unlimited) or if the trooper
     * has added fewer friends than the limit. Does not check if the trooper
     * is going — use this alongside canSignUpTrooper or $can_moderate.
     *
     * @param Trooper $trooper The trooper to check remaining slots for
     * @return bool True if the trooper has remaining friend slots
     */
    public function hasRemainingFriendSlots(Trooper $trooper): bool
    {
        $friends_allowed = $this->event->friends_allowed;

        if ($friends_allowed === null)
        {
            return true;
        }

        if ($friends_allowed === 0)
        {
            return false;
        }

        $friends = $this->event_troopers()
            ->where(EventTrooper::ADDED_BY_TROOPER_ID, $trooper->id)
            ->where(EventTrooper::STATUS, '!=', EventTrooperStatus::CANCELLED)
            ->count();

        return $friends < $friends_allowed;
    }

    /**
     * Check if there are remaining guest slots for a trooper on this shift.
     *
     * Returns true if guests_allowed is null (unlimited) or if the trooper
     * has added fewer guests than the limit. Does not check if the trooper
     * is going — use this alongside canSignUpGuest or $can_moderate.
     *
     * @param Trooper $trooper The trooper to check remaining slots for
     * @return bool True if the trooper has remaining guest slots
     */
    public function hasRemainingGuestSlots(Trooper $trooper): bool
    {
        $guests_allowed = $this->event->guests_allowed;

        if ($guests_allowed === null)
        {
            return true;
        }

        if ($guests_allowed === 0)
        {
            return false;
        }

        $guests = $this->event_guests()
            ->where(EventGuest::ADDED_BY_TROOPER_ID, $trooper->id)
            ->where(EventGuest::STATUS, '!=', EventGuestStatus::CANCELLED)
            ->count();

        return $guests < $guests_allowed;
    }

    /**
     * Check if a trooper can sign up a friend for this shift.
     *
     * A trooper can sign up a guest if the shift is open and they are already signed up.
     *
     * @param Trooper $trooper The trooper attempting to sign up a guest
     * @return bool True if the trooper can sign up a guest
     */
    public function canSignUpGuest(Trooper $trooper): bool
    {
        if ($this->is_open)
        {
            if ($this->event->require_mission_brief_ack && !$this->event->hasMissionBriefAcknowledgementFor($trooper))
            {
                return false;
            }

            if ($this->isGoing($trooper))
            {
                return $this->hasRemainingGuestSlots($trooper);
            }
        }

        return false;
    }

    /**
     * Create a calendar link for this shift.
     *
     * Generates a calendar link that can be added to various calendar applications
     * (Google Calendar, iCal, Outlook, etc.) with the shift details.
     *
     * @return Link The calendar link object
     */
    public function createCalendarLink(): Link
    {
        $timezone = config('tracker.calendar.timezone');

        $from = $this->shift_starts_at->copy()->shiftTimezone($timezone);
        $to = $this->shift_ends_at->copy()->shiftTimezone($timezone);

        $name = $this->event->name;
        $location = $this->event->venue_address;
        $description = 'Troop Tracker Event';

        // Create link
        $link = Link::create($name, $from, $to)
            ->description($description);

        if ($location !== null)
        {
            $link = $link->address($location);
        }

        return $link;
    }
}
