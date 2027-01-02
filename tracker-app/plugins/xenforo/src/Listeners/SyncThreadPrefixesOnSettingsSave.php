<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Listeners;

use App\Messages\Plugins\Commands\UpdatePluginSettings;
use App\Models\Plugin;
use App\Plugins\PluginManager;
use Hyperdrive\Events\MessageHandled;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\XenforoServiceProvider;

/**
 * Saving the XenForo plugin settings checks the thread prefixes straight away, so switching
 * them on or typing new prefix IDs relabels upcoming threads without waiting.
 */
class SyncThreadPrefixesOnSettingsSave
{
    public function __construct(private readonly PluginManager $plugins) {}

    public function handle(MessageHandled $event): void
    {
        if (!$event->message instanceof UpdatePluginSettings
            || !$event->result instanceof Plugin
            || $event->result->slug !== 'xenforo')
        {
            return;
        }

        // This request (and a sync queue) still has the config from before the save. An emptied
        // field falls back to its .env value, as at boot.
        $settings = $this->plugins->settings('xenforo');

        foreach (XenforoServiceProvider::SETTING_CONFIG as $setting => $config_key)
        {
            $value = $settings[$setting] ?? null;

            if (str_starts_with($setting, 'prefix_'))
            {
                config([$config_key => max(0, (int) $value)]);
            }
            elseif ($value !== null && $value !== '')
            {
                config([$config_key => $setting === 'base_url' ? rtrim((string) $value, '/') : $value]);
            }
        }

        dispatch(new SyncForumThreadPrefixesJob);
    }
}
