<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Messages\PostalCodes\Commands\ImportPostalCodes;
use App\Messages\PostalCodes\Queries\HasPostalCodes;
use Illuminate\Console\Command;
use Throwable;

class ImportPostalCodesCommand extends Command
{
    protected $signature = 'tracker:import-postal-codes
        {country? : Two-letter country code (default: TRACKER_POSTAL_CODE_COUNTRY)}
        {--missing : Only if that country is not imported yet (what each deploy runs)}';

    protected $description = 'Import postal code locations from GeoNames, for home postal codes in Near me.';

    public function handle(): int
    {
        $country = strtoupper((string) ($this->argument('country') ?? config('tracker.postal_code_country')));

        if ($country === '')
        {
            $this->info('Home postal codes are off (TRACKER_POSTAL_CODE_COUNTRY is empty).');

            return self::SUCCESS;
        }

        if ($this->option('missing') && HasPostalCodes::call(country_code: $country))
        {
            $this->info("{$country}: postal codes already imported.");

            return self::SUCCESS;
        }

        try
        {
            $count = ImportPostalCodes::call(country_code: $country);
            $this->info("{$country}: imported {$count} postal codes.");

            return self::SUCCESS;
        }
        catch (Throwable $e)
        {
            $this->error("{$country}: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
