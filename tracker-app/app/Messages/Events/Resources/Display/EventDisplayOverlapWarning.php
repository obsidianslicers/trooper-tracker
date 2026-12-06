<?php

declare(strict_types=1);

namespace App\Messages\Events\Resources\Display;

use App\Messages\Events\Queries\GetOverlappingSignUps;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;

/**
 * What the event page asks before a trooper signs up (or signs up again) for a shift that
 * overlaps another of their sign-ups: "You're already signed up for ...", naming each one. Only
 * a question: they can still sign up for both.
 */
final class EventDisplayOverlapWarning
{
    public static function for(EventShift $event_shift, Trooper $trooper): ?string
    {
        $overlapping = GetOverlappingSignUps::call(event_shift: $event_shift, trooper: $trooper);

        if ($overlapping->isEmpty())
        {
            return null;
        }

        $sign_ups = $overlapping
            ->map(fn (EventTrooper $event_trooper) => __('events.:event (:day, :time)', [
                'event' => $event_trooper->event_shift->event->name,
                'day' => $event_trooper->event_shift->shift_starts_at->localFormat('l, M j'),
                'time' => $event_trooper->event_shift->compact_time_display,
            ]))
            ->join(', ', ' '.__('events.and').' ');

        return __(
            "events.You're already signed up for :sign_ups, at the same time as this shift.",
            ['sign_ups' => $sign_ups],
        );
    }
}
