<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\FinalFrontier\Tests;

use App\Plugins\PluginManager;
use Illuminate\Support\Facades\Cache;

trait UsesFinalFrontierPlugin
{
    /**
     * @param  array<string, mixed>  $settings
     */
    protected function enableFinalFrontier(array $settings = []): PluginManager
    {
        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('final-frontier');

        if ($settings !== [])
        {
            $plugins->updateSettings(
                'final-frontier',
                $settings + $plugins->settings('final-frontier'),
            );
        }

        $plugins->load($plugins->findOrFail('final-frontier'));
        Cache::flush();

        return $plugins;
    }
}
