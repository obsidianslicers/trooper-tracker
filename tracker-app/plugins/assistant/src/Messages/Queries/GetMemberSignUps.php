<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Enums\EventTrooperStatus;
use App\Messages\Events\Queries\GetTroopsToConfirm;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The asking member's own sign-ups, for Ask's get_my_signups tool: the shifts they still hold a
 * place on, and every shift of the last 30 days with how it ended. A recent one still waiting
 * for their "Did you make it?" answer says so (GetTroopsToConfirm, as the bell does).
 *
 * Only the actor's own rows: the tool takes no trooper id.
 *
 * @method static array call(Actor $actor)
 */
final class GetMemberSignUps extends Message
{
    public const LIMIT = 15;

    public const RECENT_DAYS = 30;

    /**
     * @param  Actor&Trooper  $actor
     */
    public function __construct(private readonly Actor $actor) {}

    /**
     * @return array{upcoming: list<array<string, mixed>>, recent: list<array<string, mixed>>}
     */
    public function handle(): array
    {
        $to_confirm = GetTroopsToConfirm::call(trooper: $this->actor)->pluck(EventTrooper::ID)->all();

        $upcoming = $this->signUps()
            ->whereIn(EventTrooper::STATUS, EventTrooperStatus::holdingAPlaceArray())
            ->whereHas('event_shift', fn (Builder $q) => $q->where(EventShift::SHIFT_ENDS_AT, '>=', now()))
            ->get()
            ->sortBy('event_shift.shift_starts_at');

        $recent = $this->signUps()
            ->whereHas('event_shift', fn (Builder $q) => $q
                ->where(EventShift::SHIFT_ENDS_AT, '<', now())
                ->where(EventShift::SHIFT_ENDS_AT, '>=', now()->subDays(self::RECENT_DAYS)))
            ->get()
            ->sortByDesc('event_shift.shift_starts_at');

        return [
            'upcoming' => $this->rows($upcoming, []),
            'recent' => $this->rows($recent, $to_confirm),
        ];
    }

    /**
     * @return Builder<EventTrooper>
     */
    private function signUps(): Builder
    {
        return EventTrooper::query()
            ->where(EventTrooper::TROOPER_ID, $this->actor->id)
            ->whereHas('event_shift.event', fn (Builder $q) => $q->whereNull(Event::DELETED_AT))
            ->with(['event_shift.event.event_type', 'costume', 'event_shift_station', 'organization']);
    }

    /**
     * @param  Collection<int, EventTrooper>  $sign_ups
     * @param  list<int>  $to_confirm
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $sign_ups, array $to_confirm): array
    {
        return $sign_ups->take(self::LIMIT)->map(fn (EventTrooper $sign_up): array => array_filter([
            'event_id' => $sign_up->event_shift->event->id,
            'event' => $sign_up->event_shift->event->name,
            'shift' => $sign_up->event_shift->time_display,
            'status' => $sign_up->status->label(),
            'costume' => $this->costume($sign_up),
            'club' => $sign_up->organization?->name,
            'station' => $sign_up->event_shift_station?->name,
            'waiting_for_did_you_make_it' => in_array($sign_up->id, $to_confirm, true) ?: null,
            'does_not_count_as_a_troop' => $sign_up->event_shift->event->event_type?->is_counted === false ?: null,
        ], fn ($value) => $value !== null))->values()->all();
    }

    private function costume(EventTrooper $sign_up): ?string
    {
        if ($sign_up->is_attending_without_costume)
        {
            return 'none (attending without a costume)';
        }

        return $sign_up->costume?->name;
    }
}
