<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Enums\EventStatus;
use App\Enums\SignUpRefusal;
use App\Messages\Events\Queries\GetEventDisplay;
use App\Models\Event;
use App\Models\EventOrganization;
use App\Models\EventShift;
use App\Models\Organization;
use App\Models\Trooper;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;

/**
 * For Ask's explain_signup tool: where the asking member stands on each shift of one event, the
 * way the event page decides it. Their sign-up and its status when they have one; otherwise
 * whether they can sign up and, if not, why (EventShift::signUpRefusal()); and when they can,
 * whether they'd land on stand-by or wait to be picked. Also which clubs can attend and which of
 * theirs those are, and whether they have a costume the event accepts.
 *
 * Null when there's no such event, or it's a draft they can't edit: Ask says it can't find it.
 *
 * @method static array|null call(Actor $actor, int $event_id)
 */
final class ExplainMemberSignUp extends Message
{
    /**
     * @param  Actor&Trooper  $actor
     */
    public function __construct(
        private readonly Actor $actor,
        private readonly int $event_id,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function handle(): ?array
    {
        $event = Event::find($this->event_id);

        if ($event === null || ($event->status === EventStatus::DRAFT && !$this->actor->can('update', $event)))
        {
            return null;
        }

        $event = GetEventDisplay::call(event: $event, trooper: $this->actor);

        return [
            'event_id' => $event->id,
            'event' => $event->name,
            'event_status' => $event->status->label(),
            'event_type' => $event->event_type?->name,
            'counts_as_a_troop' => $event->event_type?->is_counted ?? true,
            'clubs_that_can_attend' => $this->clubsThatCanAttend($event),
            'your_clubs_that_can_attend' => $this->actor->eligibleOrgsForEvent($event)
                ->map(fn (Organization $o): string => $o->name)->values()->all(),
            'mission_brief_must_be_acknowledged' => (bool) $event->require_mission_brief_ack,
            'shifts' => $event->event_shifts
                ->map(fn (EventShift $shift): array => $this->shift($event, $shift))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return list<string>
     */
    private function clubsThatCanAttend(Event $event): array
    {
        return $event->event_organizations
            ->where(EventOrganization::CAN_ATTEND, true)
            ->map(fn (EventOrganization $eo): ?string => $eo->organization?->name)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function shift(Event $event, EventShift $shift): array
    {
        $row = ['shift' => $shift->time_display, 'shift_status' => $shift->status->label()];
        $sign_up = $shift->signUpFor($this->actor);

        if ($sign_up !== null)
        {
            return $row + [
                'your_sign_up' => $sign_up->status->label(),
                'your_costume' => $sign_up->is_attending_without_costume
                    ? 'none (attending without a costume)'
                    : $sign_up->costume?->name,
            ];
        }

        $refusal = $shift->signUpRefusal($this->actor);

        if ($refusal !== null)
        {
            return $row + ['can_sign_up' => false, 'why_not' => $this->why($refusal)];
        }

        return $row + ['can_sign_up' => true] + $this->whatHappens($event, $shift);
    }

    /**
     * @return array<string, mixed>
     */
    private function whatHappens(Event $event, EventShift $shift): array
    {
        $spots_left = $shift->trooperSpotsLeft();
        $costumes = $event->requiresCostume() ? $shift->costumeOptionsFor($this->actor) : null;
        $is_manual = in_array(EventStatus::MANUAL_SELECTION, [$shift->status, $event->status], true);

        return array_filter([
            'note' => match (true)
            {
                $is_manual => 'Command staff pick who goes from the sign-ups.',
                $spots_left === 0 => 'The shift is full: they would go on stand-by as number '
                    .($shift->standByCount() + 1).', and move up in order if someone going cancels.',
                $spots_left !== null => "{$spots_left} trooper spots left.",
                default => null,
            },
            'your_costumes_this_event_accepts' => $costumes === null ? null : array_values($costumes),
            'no_costume_note' => $costumes === []
                ? 'They have no costume this event accepts: they can still sign up, and stay pending until they pick one.'
                : null,
        ], fn ($value) => $value !== null);
    }

    private function why(SignUpRefusal $refusal): string
    {
        return match ($refusal)
        {
            SignUpRefusal::SHIFT_NOT_OPEN => 'The event or this shift is not taking sign-ups (it is not Open).',
            SignUpRefusal::MISSION_BRIEF_NOT_ACKNOWLEDGED => 'They must read and acknowledge the mission brief on the event page first.',
            SignUpRefusal::MINORS_NOT_ALLOWED => 'None of the clubs that can attend accepts members under 18.',
            SignUpRefusal::GUARDIAN_NOT_SIGNED_UP => 'Their guardian has to sign up for this shift first.',
            SignUpRefusal::ALREADY_SIGNED_UP => 'They are already on this shift.',
            SignUpRefusal::SHIFT_LIMIT_REACHED => 'They already have as many shifts on this event as it allows.',
        };
    }
}
