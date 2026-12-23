<?php

declare(strict_types=1);

namespace App\Messages\Events\Commands;

use App\Messages\Events\Queries\GetAddressPosition;
use App\Models\Event;
use App\Services\GeocodingService;
use App\Services\GoogleService;
use Hyperdrive\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Places the event's map pin from its venue address. An address an earlier event used reuses that
 * pin. Otherwise the geocoder gets two tries within the garrison's daily limit, and a result
 * outside the garrison's country or area doesn't count. When both tries fail, the event is
 * flagged so the event page asks for the pin to be placed by hand.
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
        );

        for ($attempt = 1; $position === null && $attempt <= self::ATTEMPTS; $attempt++)
        {
            if (!$this->takeDailyRequest())
            {
                Log::warning('Geocoding daily limit reached; event '.$this->event->id.' has no pin');

                return;
            }

            $position = $this->lookUp($address, $google, $nominatim);
        }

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
        $country_code = config('tracker.postal_code_country');

        try
        {
            $position = config('services.google.maps_api_key')
                ? $google->getLatitudeLongitude($address, $country_code)
                : $nominatim->getLatitudeLongitude($address, $country_code);
        }
        catch (Throwable $e)
        {
            report($e);

            return null;
        }

        return $position !== null && $this->insideBounds($position) ? $position : null;
    }

    /**
     * Counts one geocoder request against today's limit.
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
        $bounds = array_map('floatval', explode(',', (string) config('tracker.geocode.bounds')));

        if (count($bounds) !== 4)
        {
            return true;
        }

        [$south, $west, $north, $east] = $bounds;
        [$latitude, $longitude] = $position;

        return $latitude >= $south && $latitude <= $north
            && $longitude >= $west && $longitude <= $east;
    }
}
