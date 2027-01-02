<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages;

use App\Plugins\PluginManager;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\XenforoServiceProvider;

/**
 * Copies the XENFORO_* and TRACKER_REQUIRE_XENFORO .env values onto the
 * plugin's settings page. Settings already saved, false and 0 included, are kept unless
 * overwritten.
 *
 * @method static array<int, string> call(bool $overwrite = false)
 */
final class ImportXenforoEnv extends Message
{
    private const SLUG = 'xenforo';

    public function __construct(private readonly bool $overwrite = false) {}

    /**
     * @return array<int, string> The setting keys that were copied.
     */
    public function handle(PluginManager $plugins): array
    {
        $saved = $plugins->savedSettings(self::SLUG);
        $settings = collect($plugins->findOrFail(self::SLUG)->settings)->keyBy('key');
        $values = [];

        foreach (array_keys(XenforoServiceProvider::SETTING_CONFIG) as $key)
        {
            $setting = $settings->get($key);
            $env_value = $setting === null ? null : $plugins->environmentValue(self::SLUG, $setting);

            if ($env_value === null || $env_value === false
                || (array_key_exists($key, $saved) && !$this->overwrite))
            {
                continue;
            }

            $values[$key] = $env_value;
        }

        if ($values !== [])
        {
            $plugins->updateSettings(self::SLUG, $values);
        }

        return array_keys($values);
    }
}
