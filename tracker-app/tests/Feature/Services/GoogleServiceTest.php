<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Services\GoogleService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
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

    public function test_get_latitude_longitude_throws_on_a_server_error(): void
    {
        Http::fake([self::URL => Http::response([], 503)]);

        $this->expectException(RuntimeException::class);

        (new GoogleService)->getLatitudeLongitude('123 Main St');
    }

    public function test_get_latitude_longitude_throws_when_google_is_over_its_limit(): void
    {
        Http::fake([
            self::URL => Http::response(['results' => [], 'status' => 'OVER_QUERY_LIMIT']),
        ]);

        $this->expectExceptionMessage('OVER_QUERY_LIMIT');

        (new GoogleService)->getLatitudeLongitude('123 Main St');
    }

    public function test_get_latitude_longitude_logs_a_refused_key(): void
    {
        Log::spy();
        Http::fake([self::URL => Http::response([
            'results' => [],
            'status' => 'REQUEST_DENIED',
            'error_message' => 'This API key is not authorized',
        ])]);

        $this->assertNull((new GoogleService)->getLatitudeLongitude('123 Main St'));
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => str_contains($message, 'DENIED')
                && $context['error'] === 'This API key is not authorized',
        );
    }

    public function test_get_latitude_longitude_logs_nothing_for_an_address_that_isnt_found(): void
    {
        Log::spy();
        Http::fake([self::URL => Http::response(['results' => [], 'status' => 'ZERO_RESULTS'])]);

        (new GoogleService)->getLatitudeLongitude('Nowhere');

        Log::shouldNotHaveReceived('warning');
    }

    /**
     * @return array<string, mixed>
     */
    private function found(float $latitude, float $longitude): array
    {
        return [
            'results' => [
                ['geometry' => ['location' => ['lat' => $latitude, 'lng' => $longitude]]],
            ],
            'status' => 'OK',
        ];
    }
}
