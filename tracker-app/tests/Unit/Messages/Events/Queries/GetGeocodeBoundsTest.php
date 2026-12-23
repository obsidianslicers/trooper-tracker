<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Queries;

use App\Messages\Events\Queries\GetGeocodeBounds;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GetGeocodeBoundsTest extends TestCase
{
    public function test_handle_reads_south_west_north_east(): void
    {
        config(['tracker.geocode.bounds' => ' 24.3, -87.7,31.1 ,-79.9']);

        $this->assertSame(
            ['south' => 24.3, 'west' => -87.7, 'north' => 31.1, 'east' => -79.9],
            (new GetGeocodeBounds)->handle(),
        );
    }

    public function test_handle_returns_null_when_unset(): void
    {
        config(['tracker.geocode.bounds' => null]);

        $this->assertNull(GetGeocodeBounds::call());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformed(): array
    {
        return [
            'words' => ['north,south,east,west'],
            'three numbers' => ['24.3,-87.7,31.1'],
            'south above north' => ['31.1,-87.7,24.3,-79.9'],
            'west east of east' => ['24.3,-79.9,31.1,-87.7'],
        ];
    }

    #[DataProvider('malformed')]
    public function test_handle_returns_null_for_a_malformed_area(string $bounds): void
    {
        config(['tracker.geocode.bounds' => $bounds]);

        $this->assertNull(GetGeocodeBounds::call());
    }
}
