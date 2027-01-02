<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Enums\AchievementType;
use App\Models\Trooper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A trooper card under their forum posts. The forum already shows their TKID from the user sync.
 *
 * @mixin Trooper
 */
final class ForumTrooperResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            Trooper::ID => $this->id,
            'troops' => (int) ($this->getAchievementValue(AchievementType::TROOPER_SHIFTS) ?? 0),
            'path' => route('service-records.trooper', ['trooper' => $this->resource], false),
        ];
    }
}
