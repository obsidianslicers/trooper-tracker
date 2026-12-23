<?php

declare(strict_types=1);

namespace App\Messages\Events\Commands;

use App\Messages\Events\Queries\GetAddressPosition;
use App\Messages\Events\Queries\GetGeocodeBounds;
use App\Models\Event;
use App\Services\GeocodingService;
use App\Services\GoogleService;
use Hyperdrive\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Places the event's map pin from its venue address. An address an earlier event used reuses that
 * pin. Otherwise the geocoder is asked, within Google's daily limit, and asked once more only when
 * it failed in a way another try may fix (a timeout, a server error, Google busy). A result outside
 * the garrison's country or area doesn't count. When no pin comes of it, the old pin is dropped
 * and the event is flagged, so the event page asks for the pin to be placed by hand.
 *
 * @method static void call(Event $event)
 */
final class GeocodeEvent extends Message
{
    private const ATTEMPTS = 2;

    public function __construct(private readonly Event $event) {}

    public function handle(GoogleService $google, GeocodingService $nominatim): void
    {
        $address = trim((string) $this->event->venue_address);

        if ($address === '')
        {
            return;
        }

        $position = GetAddressPosition::call(
            address: $address,
            except_event_id: $this->event->id,
        ) ?? $this->lookUp($address, $google, $nominatim);

        $this->event->latitude = $position[0] ?? null;
        $this->event->longitude = $position[1] ?? null;
        $this->event->geocode_failed_at = $position === null ? now() : null;

        //  the row is already written by now, and nothing saves the event after this
        if ($this->event->exists)
        {
            $this->event->saveQuietly();
        }
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function lookUp(
        string $address,
        GoogleService $google,
        GeocodingService $nominatim,
    ): ?array {
        $use_google = (bool) config('services.google.maps_api_key');
        $country_code = config('tracker.postal_code_country');

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++)
        {
            if ($use_google && !$this->takeDailyRequest())
            {
                Log::warning("Geocoding daily limit reached; event {$this->event->id} has no pin");

                return null;
            }

            try
            {
                $position = $use_google
                    ? $google->getLatitudeLongitude($address, $country_code)
                    : $nominatim->getLatitudeLongitude($address, $country_code);

                return $position !== null && $this->insideBounds($position) ? $position : null;
            }
            catch (Throwable $e)
            {
                report($e);
            }
        }

        return null;
    }

    /**
     * Counts one Google request against today's limit.
     *
     * @return bool Whether today's limit still allows it
     */
    private function takeDailyRequest(): bool
    {
        $limit = (int) config('tracker.geocode.daily_limit');

        if ($limit <= 0)
        {
            return true;
        }

        $key = 'geocode-requests:'.now()->toDateString();
        Cache::add($key, 0, now()->endOfDay());

        return Cache::increment($key) <= $limit;
    }

    /**
     * @param  array{0: float, 1: float}  $position
     */
    private function insideBounds(array $position): bool
    {
        $bounds = GetGeocodeBounds::call();

        if ($bounds === null)
        {
            return true;
        }

        [$latitude, $longitude] = $position;

        return $latitude >= $bounds['south'] && $latitude <= $bounds['north']
            && $longitude >= $bounds['west'] && $longitude <= $bounds['east'];
    }
}
