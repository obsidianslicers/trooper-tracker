<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeocodingServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_latitude_longitude_returns_coordinates_on_success(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '40.7128', 'lon' => '-74.0060'],
            ], 200),
        ]);

        $subject = new GeocodingService;

        $result = $subject->getLatitudeLongitude('New York, NY');

        $this->assertSame([40.7128, -74.0060], $result);
    }

    public function test_get_latitude_longitude_returns_null_on_a_refused_request(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([], 403),
        ]);

        $subject = new GeocodingService;

        $this->assertNull($subject->getLatitudeLongitude('Bad'));
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function busy(): array
    {
        return ['server error' => [500], 'too many requests' => [429]];
    }

    #[DataProvider('busy')]
    public function test_get_latitude_longitude_throws_when_another_try_may_work(int $status): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([], $status),
        ]);

        $this->expectExceptionMessage("HTTP {$status}");

        (new GeocodingService)->getLatitudeLongitude('Busy');
    }

    public function test_get_latitude_longitude_returns_null_when_no_rows_found(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([], 200),
        ]);

        $subject = new GeocodingService;

        $this->assertNull($subject->getLatitudeLongitude('Missing'));
    }

    public function test_get_latitude_longitude_looks_only_in_the_country_given(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '28.5', 'lon' => '-81.4'],
            ], 200),
        ]);

        (new GeocodingService)->getLatitudeLongitude('Orlando', 'US');

        Http::assertSent(fn (Request $request): bool => $request['countrycodes'] === 'us');
    }
}
