<?php

declare(strict_types=1);

namespace App\Messages\Account\Resources;

use App\Models\TroopCorrection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * The trooper's requests for troop credit on the account's Credit Requests tab: which troop,
 * where each stands, and when it was asked and decided.
 */
class CreditRequestCollection extends ResourceCollection
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function toArray(Request $request): array
    {
        return $this->collection
            ->map(fn (TroopCorrection $correction): array => [
                TroopCorrection::ID => $correction->id,
                'event_name' => $correction->event->name,
                'troop_date' => ($correction->event_trooper?->event_shift?->shift_starts_at ?? $correction->event->event_start)
                    ?->localFormat('M j, Y'),
                'requested_on' => $correction->created_at?->localFormat('M j, Y'),
                TroopCorrection::STATUS => $correction->status->value,
                'decided_on' => $correction->decided_at?->localFormat('M j, Y'),
                'url' => route('events.troop-correction', $correction),
            ])
            ->values()
            ->all();
    }
}
