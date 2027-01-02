<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Enums\EventTrooperStatus;
use App\Models\EventTrooper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use TroopTracker\Plugins\Xenforo\Support\ForumBBCodeHelper;

/**
 * One trooper on a shift's live roster in the forum's event box, named and labelled as the
 * roster in the thread's first post.
 *
 * @mixin EventTrooper
 */
final class ForumRosterTrooperResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof EventTrooperStatus
            ? $this->status
            : EventTrooperStatus::from((string) $this->status);

        return [
            'name' => ForumBBCodeHelper::trooperName($this->trooper),
            'costume' => ForumBBCodeHelper::costumeLabel($this->resource),
            'status' => to_title($status->name)->toString(),
        ];
    }
}
