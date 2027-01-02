<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Enums\EventGuestStatus;
use App\Models\EventGuest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use TroopTracker\Plugins\Xenforo\Support\ForumBBCodeHelper;

/**
 * One guest on a shift's live roster in the forum's event box, as the thread's first post
 * lists them.
 *
 * @mixin EventGuest
 */
final class ForumRosterGuestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof EventGuestStatus
            ? $this->status
            : EventGuestStatus::from((string) $this->status);

        return [
            'name' => $this->name,
            'guest_of' => ForumBBCodeHelper::trooperName($this->added_by_trooper),
            'status' => to_title($status->name)->toString(),
        ];
    }
}
