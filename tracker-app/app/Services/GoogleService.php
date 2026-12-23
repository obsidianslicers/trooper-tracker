<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Geocodes event addresses with the Google Geocoding API, using the server key.
 */
class GoogleService
{
    /**
     * @param  string|null  $country_code  Only look in this country (two-letter code)
     * @return array{0: float, 1: float}|null The latitude and longitude, or null when not found
     */
    public function getLatitudeLongitude(string $address, ?string $country_code = null): ?array
    {
        $query = ['address' => $address, 'key' => config('services.google.maps_api_key')];

        if ($country_code)
        {
            $query['components'] = 'country:'.strtoupper($country_code);
        }

        $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', $query);
        $location = $response->json('results.0.geometry.location');

        if (!$response->successful() || !isset($location['lat'], $location['lng']))
        {
            return null;
        }

        return [(float) $location['lat'], (float) $location['lng']];
    }
}
