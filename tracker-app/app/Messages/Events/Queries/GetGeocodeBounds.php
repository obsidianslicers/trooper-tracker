<?php

declare(strict_types=1);

namespace App\Messages\Events\Queries;

use Hyperdrive\Message;

/**
 * The garrison's area from TRACKER_GEOCODE_BOUNDS ("south,west,north,east"). Null when it isn't
 * set, or when it isn't four numbers with south below north and west below east, so a typo
 * can't make every geocoding result look out of bounds.
 *
 * @method static array{south: float, west: float, north: float, east: float}|null call()
 */
final class GetGeocodeBounds extends Message
{
    /**
     * @return array{south: float, west: float, north: float, east: float}|null
     */
    public function handle(): ?array
    {
        $parts = array_map('trim', explode(',', (string) config('tracker.geocode.bounds')));

        if (count($parts) !== 4 || array_filter($parts, 'is_numeric') !== $parts)
        {
            return null;
        }

        [$south, $west, $north, $east] = array_map('floatval', $parts);

        if ($south >= $north || $west >= $east)
        {
            return null;
        }

        return compact('south', 'west', 'north', 'east');
    }
}
