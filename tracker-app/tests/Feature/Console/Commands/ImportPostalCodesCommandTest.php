<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use App\Messages\PostalCodes\Commands\ImportPostalCodes;
use App\Messages\PostalCodes\Queries\HasPostalCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class ImportPostalCodesCommandTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_imports_the_garrisons_country_by_default(): void
    {
        config(['tracker.postal_code_country' => 'GB']);
        $messages = $this->fakeMessages([ImportPostalCodes::class => 120]);

        $this->artisan('tracker:import-postal-codes')
            ->expectsOutput('GB: imported 120 postal codes.')
            ->assertExitCode(0);

        $messages->assertCalled(
            ImportPostalCodes::class,
            fn (array $params): bool => $params['country_code'] === 'GB',
        );
    }

    public function test_imports_the_country_named(): void
    {
        $messages = $this->fakeMessages([ImportPostalCodes::class => 5]);

        $this->artisan('tracker:import-postal-codes', ['country' => 'nz'])->assertExitCode(0);

        $messages->assertCalled(
            ImportPostalCodes::class,
            fn (array $params): bool => $params['country_code'] === 'NZ',
        );
    }

    public function test_missing_skips_a_country_already_imported(): void
    {
        config(['tracker.postal_code_country' => 'US']);
        $messages = $this->fakeMessages([
            HasPostalCodes::class => true,
            ImportPostalCodes::class => 5,
        ]);

        $this->artisan('tracker:import-postal-codes', ['--missing' => true])
            ->expectsOutput('US: postal codes already imported.')
            ->assertExitCode(0);

        $messages->assertNotCalled(ImportPostalCodes::class);
    }

    public function test_does_nothing_when_home_postal_codes_are_off(): void
    {
        config(['tracker.postal_code_country' => null]);
        $messages = $this->fakeMessages([ImportPostalCodes::class => 5]);

        $this->artisan('tracker:import-postal-codes', ['--missing' => true])->assertExitCode(0);

        $messages->assertNotCalled(ImportPostalCodes::class);
    }

    public function test_a_failed_import_is_reported_and_fails_the_command(): void
    {
        config(['tracker.postal_code_country' => 'XX']);
        $this->fakeMessages([ImportPostalCodes::class => fn () => throw new RuntimeException('GeoNames has no postal codes for XX.')]);

        $this->artisan('tracker:import-postal-codes')
            ->expectsOutput('XX: GeoNames has no postal codes for XX.')
            ->assertExitCode(1);
    }
}
