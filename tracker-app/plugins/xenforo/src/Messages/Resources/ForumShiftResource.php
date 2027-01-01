<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Models\EventShift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shift in the forum's event box.
 *
 * @mixin EventShift
 */
final class ForumShiftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'time' => $this->time_display,
            'spots_left' => $this->trooperSpotsLeft(),
            'stand_by' => $this->standByCount(),
        ];
    }
}
