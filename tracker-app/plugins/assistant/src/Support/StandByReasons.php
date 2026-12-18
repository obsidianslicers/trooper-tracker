<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

use App\Enums\EventTrooperStatus;
use App\Enums\RosterLimit;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventShiftStation;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Services\EventRosterCapacityService;
use Illuminate\Support\Collection;

/**
 * Ask's sentences about stand-by for ExplainMemberSignUp: why a member's sign-up is on stand-by
 * (the limit EventRosterCapacityService::fullLimit() finds full) and their place in line, and
 * whether a new sign-up would go or wait. English facts for Claude, like the tools' other text.
 */
final readonly class StandByReasons
{
    public function __construct(private EventRosterCapacityService $capacity) {}

    /**
     * @return array{why_on_stand_by: string, place_in_stand_by_line?: int}
     */
    public function forSignUp(Event $event, EventShift $shift, EventTrooper $sign_up): array
    {
        $place = $shift->event_troopers()
            ->where(EventTrooper::STATUS, EventTrooperStatus::STAND_BY)
            ->orderBy(EventTrooper::SIGNED_UP_AT)
            ->orderBy(EventTrooper::ID)
            ->pluck(EventTrooper::ID)
            ->search($sign_up->id);

        return array_filter([
            'why_on_stand_by' => $this->limit($event, $shift, $sign_up),
            'place_in_stand_by_line' => $place === false ? null : $place + 1,
        ], fn ($value) => $value !== null);
    }

    /**
     * What a new sign-up would get, or null when there's nothing to say (no limits).
     *
     * @param  Collection<int, Organization>  $clubs  the clubs they could troop for
     */
    public function forNewSignUp(EventShift $shift, Collection $clubs): ?string
    {
        $stand_by = 'they would go on stand-by as number '.($shift->standByCount() + 1)
            .', and move up in order if someone going cancels.';
        $full = $clubs->filter(fn (Organization $club): bool => $shift->orgTroopersMaxed($club->id));

        return match (true)
        {
            $shift->troopersMaxed() => 'The shift is full: '.$stand_by,
            $clubs->isNotEmpty() && $full->count() === $clubs->count() => 'The spots for '
                .$full->pluck(Organization::NAME)->implode(', ').' are full: '.$stand_by,
            $full->isNotEmpty() => 'The spots for '.$full->pluck(Organization::NAME)->implode(', ')
                .' are full, so they would go on stand-by if they troop for that club.',
            $shift->usesStations() => $this->stations($shift, $stand_by),
            default => $this->spotsLeft($shift),
        };
    }

    private function limit(Event $event, EventShift $shift, EventTrooper $sign_up): string
    {
        $club_id = $sign_up->effectiveOrgId($event);
        $limit = $this->capacity->fullLimit(
            $shift,
            $club_id,
            $sign_up->event_shift_station_id,
            $sign_up->is_handler,
        );

        return match ($limit)
        {
            RosterLimit::STATION => $sign_up->event_shift_station === null
                ? 'This shift has stations and they have not picked one.'
                : "Their station ({$sign_up->event_shift_station->name}) is full.",
            RosterLimit::TROOPERS => 'The shift\'s trooper spots are full.',
            RosterLimit::HANDLERS => 'The shift\'s handler spots are full.',
            RosterLimit::CLUB => 'The spots for '
                .(Organization::find($club_id)?->name ?? 'their club').' are full.',
            null => 'No limit is full right now. Stand-bys move up when someone going cancels, '
                .'and command staff can move them up any time.',
        };
    }

    private function stations(EventShift $shift, string $stand_by): string
    {
        $open = $shift->event_shift_stations
            ->reject(fn (EventShiftStation $station): bool => $shift->stationMaxed($station->id))
            ->pluck(EventShiftStation::NAME);

        return $open->isEmpty()
            ? 'Every station on this shift is full: '.$stand_by
            : 'They pick a station when they sign up. Stations with room: '.$open->implode(', ').'.';
    }

    private function spotsLeft(EventShift $shift): ?string
    {
        $spots_left = $shift->trooperSpotsLeft();

        return $spots_left === null ? null : "{$spots_left} trooper spots left.";
    }
}
