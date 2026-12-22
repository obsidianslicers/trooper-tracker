<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use App\Messages\PostalCodes\Commands\ImportPostalCodes;
use App\Messages\PostalCodes\Queries\GetMissingPostalCodeCountries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class ImportPostalCodesCommandTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_imports_the_garrisons_countries_by_default(): void
    {
        config(['tracker.postal_code_countries' => ['GB', 'IE']]);
        $messages = $this->fakeMessages([ImportPostalCodes::class => 120]);

        $this->artisan('tracker:import-postal-codes')
            ->expectsOutput('GB: imported 120 postal codes.')
            ->expectsOutput('IE: imported 120 postal codes.')
            ->assertExitCode(0);

        $messages->assertCalled(ImportPostalCodes::class, times: 2);
    }

    public function test_imports_the_countries_named(): void
    {
        $messages = $this->fakeMessages([ImportPostalCodes::class => 5]);

        $this->artisan('tracker:import-postal-codes', ['countries' => ['nz']])->assertExitCode(0);

        $messages->assertCalled(
            ImportPostalCodes::class,
            fn (array $params): bool => $params['country_code'] === 'NZ',
        );
    }

    public function test_missing_imports_only_countries_not_imported_yet(): void
    {
        $messages = $this->fakeMessages([
            GetMissingPostalCodeCountries::class => [],
            ImportPostalCodes::class => 5,
        ]);

        $this->artisan('tracker:import-postal-codes', ['--missing' => true])
            ->expectsOutput('No postal code countries to import.')
            ->assertExitCode(0);

        $messages->assertNotCalled(ImportPostalCodes::class);
    }

    public function test_a_failed_country_is_reported_and_fails_the_command(): void
    {
        config(['tracker.postal_code_countries' => ['XX']]);
        $this->fakeMessages([ImportPostalCodes::class => fn () => throw new RuntimeException('GeoNames has no postal codes for XX.')]);

        $this->artisan('tracker:import-postal-codes')
            ->expectsOutput('XX: GeoNames has no postal codes for XX.')
            ->assertExitCode(1);
    }
}
