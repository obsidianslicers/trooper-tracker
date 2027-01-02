<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Listeners;

use App\Messages\Plugins\Commands\UpdatePluginSettings;
use App\Models\Plugin;
use Hyperdrive\Events\MessageHandled;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;
use TroopTracker\Plugins\Xenforo\XenforoServiceProvider;

/**
 * Saving the XenForo plugin settings checks the thread prefixes straight away, so switching
 * them on or typing new prefix IDs relabels upcoming threads without waiting.
 */
class SyncThreadPrefixesOnSettingsSave
{
    public function handle(MessageHandled $event): void
    {
        if (!$event->message instanceof UpdatePluginSettings
            || !$event->result instanceof Plugin
            || $event->result->slug !== 'xenforo')
        {
            return;
        }

        // This request (and a sync queue) still has the config from before the save
        foreach (XenforoServiceProvider::SETTING_CONFIG as $setting => $config_key)
        {
            $value = $event->result->settings[$setting] ?? null;

            if ($value !== null && $value !== '' && !str_starts_with($setting, 'prefix_'))
            {
                config([$config_key => $setting === 'base_url' ? rtrim((string) $value, '/') : $value]);
            }
        }

        // An emptied prefix ID falls back to XENFORO_PREFIX_*, as at boot
        foreach (ForumThreadPrefix::KEYS as $key)
        {
            $saved = (int) ($event->result->settings["prefix_{$key}"] ?? 0);
            $prefix_id = $saved > 0 ? $saved : (int) env('XENFORO_PREFIX_'.strtoupper($key), 0);
            config(["plugins.xenforo.prefixes.{$key}" => $prefix_id]);
        }

        dispatch(new SyncForumThreadPrefixesJob);
    }
}
