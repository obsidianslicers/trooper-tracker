<?php

declare(strict_types=1);

namespace App\Messages\Events\Resources;

use App\Models\PostalCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Where the trooper's home postal code is, for Near me on the upcoming events list. Only the
 * code's centre, never a street address.
 *
 * @mixin PostalCode
 */
class HomePositionResource extends JsonResource
{
    public function __construct(PostalCode $postal_code, private readonly string $entered)
    {
        parent::__construct($postal_code);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'postal_code' => $this->entered,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
        ];
    }
}
