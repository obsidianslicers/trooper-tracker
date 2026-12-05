<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use Anthropic\Client;
use App\Plugins\PluginManager;
use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Assistant\Contracts\ClaudeClient;

trait UsesAssistantPlugin
{
    protected FakeClaudeClient $claude;

    protected function enableAssistant(array $settings = []): PluginManager
    {
        if (!class_exists(Client::class))
        {
            $this->markTestSkipped(
                'anthropic-ai/sdk is not installed. Enable the plugin and deploy, or run composer require anthropic-ai/sdk.'
            );
        }

        config(['plugins.assistant.api_key' => 'test-key']);

        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('assistant');
        $plugins->load($plugins->findOrFail('assistant'));

        if ($settings !== [])
        {
            $plugins->updateSettings('assistant', $settings);
        }

        Route::getRoutes()->refreshNameLookups();

        $this->claude = new FakeClaudeClient;
        $this->app->instance(ClaudeClient::class, $this->claude);

        return $plugins;
    }
}
