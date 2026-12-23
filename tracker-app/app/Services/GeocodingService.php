<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Geocodes event addresses with OpenStreetMap's Nominatim, when there's no Google key.
 */
class GeocodingService
{
    private const TIMEOUT_SECONDS = 5;

    /**
     * @param  string|null  $country_code  Only look in this country (two-letter code)
     * @return array{0: float, 1: float}|null The latitude and longitude, or null when not found
     *
     * @throws RuntimeException When Nominatim failed in a way another try may fix
     */
    public function getLatitudeLongitude(string $query, ?string $country_code = null): ?array
    {
        $params = ['q' => $query, 'format' => 'json', 'limit' => 1];

        if ($country_code)
        {
            $params['countrycodes'] = strtolower($country_code);
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->get('https://nominatim.openstreetmap.org/search', $params);

        if ($response->serverError() || $response->status() === 429)
        {
            throw new RuntimeException("Nominatim returned HTTP {$response->status()}");
        }

        if (!$response->successful() || empty($response[0]))
        {
            return null;
        }

        return [(float) $response[0]['lat'], (float) $response[0]['lon']];
    }
}
