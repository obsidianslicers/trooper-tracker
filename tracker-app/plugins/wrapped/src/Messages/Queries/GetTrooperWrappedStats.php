<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\Queries;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Models\AwardTrooper;
use App\Models\Costume;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventUpload;
use App\Models\Trooper;
use App\Models\TrooperAchievement;
use App\Models\TrooperCostume;
use Carbon\CarbonImmutable;
use Hyperdrive\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A trooper's year in numbers, for their Wrapped. Only troops recorded on this tracker count:
 * troops from linked trackers (HoloNet) live in that plugin's own tables and are never read.
 *
 * Troops follow the service record's rules (attended, the event type counts, one troop per day
 * when that is on); hours and charity count every attended shift of a closed event. The result
 * holds no translated text, so it can be kept and shown in any language.
 *
 * @method static array<string, mixed> call(Trooper $trooper, int $year)
 */
final class GetTrooperWrappedStats extends Message
{
    private const TOP = 5;

    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $attended = $this->attended()->get();
        $troops = $this->attended()->counted()->get();
        $closed = $attended->filter(
            fn (EventTrooper $et): bool => $et->event_shift->event->status === EventStatus::CLOSED,
        );

        return [
            'year' => $this->year,
            'troops' => $troops->count(),
            'shifts' => $attended->count(),
            'hours' => (int) $closed->sum($this->hours(...)),
            'funds' => round((float) $closed->sum($this->funds(...)), 2),
            'charities' => $this->charities($closed),
            'months' => $this->tally($troops, $this->monthOf(...), 12),
            'weekdays' => $this->tally($troops, $this->weekdayOf(...), 7),
            'first_troop' => $this->troop($troops->first()),
            'last_troop' => $this->troop($troops->last()),
            'costumes' => $this->top(
                $troops->reject($this->isBadgeCostume(...))->map($this->costumeName(...)),
            ),
            'handler_troops' => $troops->where(EventTrooper::IS_HANDLER, true)->count(),
            'event_types' => $this->top($troops->map($this->eventTypeName(...))),
            'biggest_troop' => $this->biggestTroop($attended),
            'squad' => $this->squad($attended),
            'milestones' => $this->milestones(),
            'awards' => $this->awards(),
            'photos' => $this->photos(),
        ];
    }

    /**
     * @return Builder<EventTrooper>
     */
    private function attended(): Builder
    {
        [$from, $to] = $this->range();

        return EventTrooper::query()
            ->with(['costume', 'event_shift.event.event_type'])
            ->where(EventTrooper::TROOPER_ID, $this->trooper->id)
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED)
            ->whereHas(
                'event_shift',
                fn (Builder $q) => $q->whereBetween(EventShift::SHIFT_STARTS_AT, [$from, $to]),
            )
            ->orderBy(
                EventShift::query()
                    ->select(EventShift::SHIFT_STARTS_AT)
                    ->whereColumn(EventShift::ID, 'tt_event_troopers.event_shift_id')
                    ->limit(1)
            );
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(): array
    {
        $from = CarbonImmutable::create($this->year, 1, 1);

        return [$from, $from->endOfYear()];
    }

    private function hours(EventTrooper $et): int
    {
        return $et->event_shift->effective_charity_hours;
    }

    private function monthOf(EventShift $shift): int
    {
        return $shift->shift_starts_at->month - 1;
    }

    private function weekdayOf(EventShift $shift): int
    {
        return $shift->shift_starts_at->dayOfWeekIso - 1;
    }

    private function funds(EventTrooper $et): float
    {
        $shift = $et->event_shift;

        return (float) $shift->charity_direct_funds + (float) $shift->charity_indirect_funds;
    }

    private function costumeName(EventTrooper $et): ?string
    {
        return $et->costume?->name;
    }

    private function eventTypeName(EventTrooper $et): ?string
    {
        return $et->event_shift->event->event_type?->name;
    }

    /**
     * @param  Collection<int, EventTrooper>  $closed
     * @return list<string>
     */
    private function charities(Collection $closed): array
    {
        return $closed
            ->map(fn (EventTrooper $et): string => trim((string) $et->event_shift->charity_name))
            ->filter()
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, EventTrooper>  $troops
     * @param  callable(EventShift): int  $slot
     * @return list<int>
     */
    private function tally(Collection $troops, callable $slot, int $slots): array
    {
        $counts = array_fill(0, $slots, 0);

        foreach ($troops as $et)
        {
            $counts[$slot($et->event_shift)]++;
        }

        return $counts;
    }

    /**
     * @return array{event: string, date: string}|null
     */
    private function troop(?EventTrooper $et): ?array
    {
        return $et === null ? null : [
            'event' => $et->event_shift->event->name,
            'date' => $et->event_shift->shift_starts_at->toDateString(),
        ];
    }

    private function isBadgeCostume(EventTrooper $et): bool
    {
        return in_array($et->costume?->name, [Costume::HANDLER, Costume::COMMAND_STAFF], true);
    }

    /**
     * The most common names, most first.
     *
     * @param  Collection<int, string|null>  $names
     * @return list<array{name: string, troops: int}>
     */
    private function top(Collection $names): array
    {
        return $names
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(self::TOP)
            ->map(fn (int $troops, string $name): array => ['name' => $name, 'troops' => $troops])
            ->values()
            ->all();
    }

    /**
     * The troop with the most troopers there.
     *
     * @param  Collection<int, EventTrooper>  $attended
     * @return array{event: string, date: string, troopers: int}|null
     */
    private function biggestTroop(Collection $attended): ?array
    {
        if ($attended->isEmpty())
        {
            return null;
        }

        $sizes = $this->fellowTroopers($attended)
            ->groupBy(EventTrooper::EVENT_SHIFT_ID)
            ->map(fn (Collection $rows): int => $rows->count() + 1);
        $biggest = $attended
            ->sortByDesc(fn (EventTrooper $et): int => $sizes[$et->event_shift_id] ?? 1)
            ->first();

        return $this->troop($biggest) + ['troopers' => $sizes[$biggest->event_shift_id] ?? 1];
    }

    /**
     * The troopers they trooped beside most.
     *
     * @param  Collection<int, EventTrooper>  $attended
     * @return list<array{name: string, troops: int, photo: string|null}>
     */
    private function squad(Collection $attended): array
    {
        $counts = $this->fellowTroopers($attended)
            ->countBy(EventTrooper::TROOPER_ID)
            ->sortDesc()
            ->take(3);
        $troopers = Trooper::query()
            ->with('trooper_costumes')
            ->findMany($counts->keys())
            ->keyBy(Trooper::ID);

        return $counts
            ->filter(fn (int $troops, int $id): bool => $troopers->has($id))
            ->map(fn (int $troops, int $id): array => [
                'name' => $troopers[$id]->display_name,
                'troops' => $troops,
                'photo' => $this->photo($troopers[$id]),
            ])
            ->values()
            ->all();
    }

    /**
     * The trooper's costume photo from the club, as the public roster shows it.
     */
    private function photo(Trooper $trooper): ?string
    {
        return $trooper->trooper_costumes
            ->first(fn (TrooperCostume $costume): bool => !empty($costume->image_url_sm))
            ?->image_url_sm;
    }

    /**
     * Everyone else who attended the same shifts.
     *
     * @param  Collection<int, EventTrooper>  $attended
     * @return Collection<int, EventTrooper>
     */
    private function fellowTroopers(Collection $attended): Collection
    {
        $shift_ids = $attended->pluck(EventTrooper::EVENT_SHIFT_ID)->unique();

        return once(fn (): Collection => EventTrooper::query()
            ->whereIn(EventTrooper::EVENT_SHIFT_ID, $shift_ids)
            ->where(EventTrooper::STATUS, EventTrooperStatus::ATTENDED)
            ->where(EventTrooper::TROOPER_ID, '!=', $this->trooper->id)
            ->get([EventTrooper::EVENT_SHIFT_ID, EventTrooper::TROOPER_ID]));
    }

    /**
     * Milestones first earned this year, as their type and club so they can be named in any
     * language. A club milestone that only repeats the overall one is left out.
     *
     * @return list<array{type: string, organization_id: int|null}>
     */
    private function milestones(): array
    {
        return TrooperAchievement::query()
            ->withClubCount()
            ->where(TrooperAchievement::TROOPER_ID, $this->trooper->id)
            ->whereBetween(TrooperAchievement::ACHIEVEMENT_DATE, $this->range())
            ->get()
            ->filter(fn (TrooperAchievement $achievement): bool => $achievement->type->isMilestone()
                && (bool) $achievement->value
                && !$achievement->repeatsOverallMilestone())
            ->map(fn (TrooperAchievement $achievement): array => [
                'type' => $achievement->type->value,
                'organization_id' => $achievement->organization_id,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function awards(): array
    {
        return AwardTrooper::query()
            ->with('award')
            ->where(AwardTrooper::TROOPER_ID, $this->trooper->id)
            ->whereBetween(AwardTrooper::AWARD_DATE, $this->range())
            ->orderBy(AwardTrooper::AWARD_DATE)
            ->get()
            ->map(fn (AwardTrooper $award): ?string => $award->award?->name)
            ->filter()
            ->values()
            ->all();
    }

    private function photos(): int
    {
        return EventUpload::query()
            ->where(EventUpload::TROOPER_ID, $this->trooper->id)
            ->whereBetween(EventUpload::CREATED_AT, $this->range())
            ->count();
    }
}
