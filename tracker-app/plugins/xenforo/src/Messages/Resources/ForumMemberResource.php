<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A forum member suggested for an @mention in the event page's reply box: their username (what
 * the mention needs), their name from the fullname field, and their avatar.
 *
 * @mixin array<string, mixed>
 */
final class ForumMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $avatar = $this->resource['avatar_urls']['s'] ?? $this->resource['avatar_urls']['m'] ?? null;
        $name = trim((string) ($this->resource['custom_fields']['fullname'] ?? ''));

        return [
            'username' => (string) $this->resource['username'],
            'name' => $name !== '' && $name !== $this->resource['username'] ? $name : null,
            'avatar_url' => is_string($avatar) && str_starts_with($avatar, 'http') ? $avatar : null,
        ];
    }
}
