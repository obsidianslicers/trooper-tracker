<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Anniversary50\Tests;

use App\Plugins\PluginManager;

trait UsesAnniversaryPlugin
{
    /**
     * @param  array<string, mixed>  $settings
     */
    protected function enableAnniversary(array $settings = []): void
    {
        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('anniversary-50');

        if ($settings !== [])
        {
            $plugins->updateSettings('anniversary-50', $settings);
        }

        $plugins->load($plugins->findOrFail('anniversary-50'));
    }
}
