<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Console;

use Illuminate\Console\Command;
use TroopTracker\Plugins\Wrapped\Messages\Commands\NotifyTroopersOfWrapped;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

class NotifyTroopersCommand extends Command
{
    protected $signature = 'wrapped:notify
        {--year= : The year to announce (default: the year open now)}';

    protected $description = 'Tell troopers their Wrapped is ready (once a year each)';

    public function handle(WrappedSeason $season): int
    {
        $year = $this->option('year') !== null
            ? (int) $this->option('year')
            : $season->featuredYear();

        if ($year === null)
        {
            $this->info('No Wrapped is open right now.');

            return self::SUCCESS;
        }

        $sent = NotifyTroopersOfWrapped::call(year: $year);
        $this->info("Told {$sent} troopers their {$year} Wrapped is ready.");

        return self::SUCCESS;
    }
}
