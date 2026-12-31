<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Tests;

use App\Plugins\PluginManager;
use Carbon\CarbonImmutable;

trait UsesGalacticHolidays
{
    /**
     * @param  array<string, mixed>  $settings
     */
    protected function enableHolidays(array $settings = []): PluginManager
    {
        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('galactic-holidays');

        if ($settings !== [])
        {
            $plugins->updateSettings(
                'galactic-holidays',
                $settings + $plugins->settings('galactic-holidays'),
            );
        }

        $plugins->load($plugins->findOrFail('galactic-holidays'));

        return $plugins;
    }

    /**
     * Puts the site in $timezone, and the time at $time there.
     */
    protected function travelToSiteTime(string $time, string $timezone = 'America/New_York'): void
    {
        config(['tracker.calendar.timezone' => $timezone]);
        $this->travelTo(CarbonImmutable::parse($time, $timezone));
    }
}
