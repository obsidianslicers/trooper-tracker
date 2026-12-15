<?php

declare(strict_types=1);

namespace App\Messages\Events\Resources\Display;

use App\Enums\EventTrooperStatus;
use App\Models\Costume;
use App\Models\EventShift;
use App\Models\EventTrooper;
use Illuminate\Support\Collection;

/**
 * What a costume picker on the event page warns about: for each costume whose face character
 * (Darth Vader, say) someone already has on the shift, "Jane Doe is already signed up as Darth
 * Vader on this shift." Any of a character's costumes counts. Only sign-ups that still hold a
 * place count, by their main costume, not the backup. Only a warning: they can still pick it.
 */
final class EventDisplayFaceCharacterWarnings
{
    /**
     * @param  array<int, int|string>  $costume_ids  the costumes the picker offers
     * @param  EventTrooper|null  $except  the sign-up being edited, which doesn't count against itself
     * @return array<int, string> costume id => warning, for the costumes that are taken
     */
    public static function for(EventShift $event_shift, array $costume_ids, ?EventTrooper $except = null): array
    {
        if ($costume_ids === [])
        {
            return [];
        }

        $taken = self::takenCharacters($event_shift, $except);

        if ($taken->isEmpty())
        {
            return [];
        }

        return Costume::query()
            ->whereKey($costume_ids)
            ->whereNotNull(Costume::FACE_CHARACTER)
            ->get([Costume::ID, Costume::FACE_CHARACTER])
            ->filter(fn (Costume $costume) => $taken->has(self::key($costume->face_character)))
            ->mapWithKeys(fn (Costume $costume) => [
                $costume->id => self::sentence(
                    $taken->get(self::key($costume->face_character)),
                    $costume->face_character,
                ),
            ])
            ->all();
    }

    /**
     * Who is already each face character on the shift, keyed by the character in lower case.
     *
     * @return Collection<string, Collection<int, string>>
     */
    private static function takenCharacters(EventShift $event_shift, ?EventTrooper $except): Collection
    {
        $event_shift->loadMissing(['event_troopers.costume', 'event_troopers.trooper']);

        return $event_shift->event_troopers
            ->filter(fn (EventTrooper $sign_up) => $sign_up->id !== $except?->id
                && in_array($sign_up->status, EventTrooperStatus::holdingAPlaceArray(), true)
                && $sign_up->costume?->face_character !== null)
            ->groupBy(fn (EventTrooper $sign_up) => self::key($sign_up->costume->face_character))
            ->map(fn (Collection $sign_ups) => $sign_ups
                ->map(fn (EventTrooper $sign_up) => $sign_up->trooper?->display_name)
                ->filter()
                ->unique()
                ->values())
            ->filter(fn (Collection $names) => $names->isNotEmpty());
    }

    /**
     * @param  Collection<int, string>  $names
     */
    private static function sentence(Collection $names, string $face_character): string
    {
        return trans_choice(
            'events.:names is already signed up as :character on this shift.|:names are already signed up as :character on this shift.',
            $names->count(),
            [
                'names' => $names->join(', ', ' '.__('events.and').' '),
                'character' => $face_character,
            ],
        );
    }

    /**
     * The picker's options ({value: costume id, label}), each taken one with its 'warning'.
     *
     * @param  array<int, string>  $costumes  costume id => name, in picker order
     * @return list<array{value: string, label: string, warning?: string}>
     */
    public static function options(EventShift $event_shift, array $costumes, ?EventTrooper $except = null): array
    {
        $warnings = self::for($event_shift, array_keys($costumes), $except);

        return collect($costumes)
            ->map(fn (string $name, int $id) => array_filter([
                'value' => (string) $id,
                'label' => $name,
                'warning' => $warnings[$id] ?? null,
            ], fn (?string $value) => $value !== null))
            ->values()
            ->all();
    }

    private static function key(string $face_character): string
    {
        return mb_strtolower(trim($face_character));
    }
}
