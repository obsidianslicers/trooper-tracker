<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\PostalCodes\Queries;

use App\Messages\PostalCodes\Queries\GetMissingPostalCodeCountries;
use App\Models\PostalCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetMissingPostalCodeCountriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_lists_the_garrisons_countries_not_imported_yet(): void
    {
        config(['tracker.postal_code_countries' => ['GB', 'IE', 'US']]);
        PostalCode::factory()->at('GB', 'SW1A', 51.50, -0.14)->create();
        PostalCode::factory()->at('FR', '75001', 48.86, 2.34)->create();

        $this->assertSame(['IE', 'US'], (new GetMissingPostalCodeCountries)->handle());
    }
}
