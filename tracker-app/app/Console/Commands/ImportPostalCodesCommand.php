<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Messages\PostalCodes\Commands\ImportPostalCodes;
use App\Messages\PostalCodes\Queries\GetMissingPostalCodeCountries;
use Illuminate\Console\Command;
use Throwable;

class ImportPostalCodesCommand extends Command
{
    protected $signature = 'tracker:import-postal-codes
        {countries?* : Two-letter country codes (default: TRACKER_POSTAL_CODE_COUNTRIES)}
        {--missing : Only countries not imported yet (what each deploy runs)}';

    protected $description = 'Import postal code locations from GeoNames, for home postal codes in Near me.';

    public function handle(): int
    {
        $countries = $this->countries();

        if ($countries === [])
        {
            $this->info('No postal code countries to import.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($countries as $country)
        {
            $failed = !$this->import($country) || $failed;
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function countries(): array
    {
        if ($this->option('missing'))
        {
            return GetMissingPostalCodeCountries::call();
        }

        $countries = array_map('strtoupper', (array) $this->argument('countries'));

        return $countries !== [] ? $countries : config('tracker.postal_code_countries');
    }

    private function import(string $country): bool
    {
        try
        {
            $count = ImportPostalCodes::call(country_code: $country);
            $this->info("{$country}: imported {$count} postal codes.");

            return true;
        }
        catch (Throwable $e)
        {
            $this->error("{$country}: {$e->getMessage()}");

            return false;
        }
    }
}
