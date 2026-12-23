<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Geocodes event addresses with the Google Geocoding API, using the server key.
 */
class GoogleService
{
    private const TIMEOUT_SECONDS = 5;

    /** Statuses worth one more try: Google was busy, not the address. */
    private const RETRYABLE = ['OVER_QUERY_LIMIT', 'UNKNOWN_ERROR'];

    /**
     * @param  string|null  $country_code  Only look in this country (two-letter code)
     * @return array{0: float, 1: float}|null The latitude and longitude, or null when not found
     *
     * @throws RuntimeException When Google failed in a way another try may fix
     */
    public function getLatitudeLongitude(string $address, ?string $country_code = null): ?array
    {
        $query = ['address' => $address, 'key' => config('services.google.maps_api_key')];

        if ($country_code)
        {
            $query['components'] = 'country:'.strtoupper($country_code);
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->get('https://maps.googleapis.com/maps/api/geocode/json', $query);
        $status = (string) $response->json('status');

        if ($response->serverError())
        {
            throw new RuntimeException("Google geocoding returned HTTP {$response->status()}");
        }

        if (in_array($status, self::RETRYABLE, true))
        {
            throw new RuntimeException("Google geocoding returned {$status}");
        }

        if (!in_array($status, ['OK', 'ZERO_RESULTS'], true))
        {
            //  REQUEST_DENIED and the like: the key or its restrictions, not the address
            Log::warning("Google geocoding returned {$status}", [
                'error' => $response->json('error_message'),
            ]);
        }

        $location = $response->json('results.0.geometry.location');

        return isset($location['lat'], $location['lng'])
            ? [(float) $location['lat'], (float) $location['lng']]
            : null;
    }
}
