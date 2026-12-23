<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Services\GoogleService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleServiceTest extends TestCase
{
    private const URL = 'https://maps.googleapis.com/maps/api/geocode/json*';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.maps_api_key' => 'server-key']);
    }

    public function test_get_latitude_longitude_returns_coordinates_from_google_response(): void
    {
        Http::fake([self::URL => Http::response($this->found(12.345, -67.89))]);

        $result = (new GoogleService)->getLatitudeLongitude('123 Main St');

        $this->assertSame([12.345, -67.89], $result);
        Http::assertSent(fn (Request $request): bool => $request['address'] === '123 Main St'
            && $request['key'] === 'server-key'
            && !isset($request['components']));
    }

    public function test_get_latitude_longitude_looks_only_in_the_country_given(): void
    {
        Http::fake([self::URL => Http::response($this->found(28.5, -81.4))]);

        (new GoogleService)->getLatitudeLongitude('123 Main St', 'us');

        Http::assertSent(fn (Request $request): bool => $request['components'] === 'country:US');
    }

    public function test_get_latitude_longitude_returns_null_when_nothing_is_found(): void
    {
        Http::fake([self::URL => Http::response(['results' => [], 'status' => 'ZERO_RESULTS'])]);

        $this->assertNull((new GoogleService)->getLatitudeLongitude('Nowhere'));
    }

    public function test_get_latitude_longitude_returns_null_on_an_error_response(): void
    {
        Http::fake([self::URL => Http::response([], 500)]);

        $this->assertNull((new GoogleService)->getLatitudeLongitude('123 Main St'));
    }

    /**
     * @return array<string, mixed>
     */
    private function found(float $latitude, float $longitude): array
    {
        return [
            'results' => [['geometry' => ['location' => ['lat' => $latitude, 'lng' => $longitude]]]],
            'status' => 'OK',
        ];
    }
}
