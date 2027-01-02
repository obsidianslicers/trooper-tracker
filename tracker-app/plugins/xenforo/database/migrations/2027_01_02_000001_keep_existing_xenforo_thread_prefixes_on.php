<?php

declare(strict_types=1);

use App\Models\Plugin;
use Illuminate\Database\Migrations\Migration;

/**
 * Thread prefixes became a switch that starts off. A tracker that already labelled its threads
 * with prefix IDs (saved here or in XENFORO_PREFIX_*) keeps them on, and XENFORO_USE_PREFIXES is
 * saved as the setting, so the settings page shows what's in use and saving it changes nothing.
 */
return new class extends Migration {
    private const KEYS = ['open', 'full', 'cancelled', 'completed'];

    public function up(): void
    {
        $record = Plugin::query()->where(Plugin::SLUG, 'xenforo')->first();

        if ($record === null)
        {
            return;
        }

        $settings = $record->settings ?? [];

        // Config first: env() reads nothing once the config is cached
        $env = config('plugins.xenforo.use_prefixes') ?? env('XENFORO_USE_PREFIXES');

        if (array_key_exists('use_prefixes', $settings) || ($env === null && !$this->hasPrefixIds($settings)))
        {
            return;
        }

        // The settings page shows what's saved, so save the value in use
        $settings['use_prefixes'] = $env === null ? true : (bool) $env;
        $record->settings = $settings;
        $record->save();
    }

    public function down(): void {}

    /**
     * @param  array<string, mixed>  $settings
     */
    private function hasPrefixIds(array $settings): bool
    {
        foreach (self::KEYS as $key)
        {
            $env = (int) (config("plugins.xenforo.prefixes.{$key}") ?? env('XENFORO_PREFIX_'.strtoupper($key), 0));

            if ((int) ($settings["prefix_{$key}"] ?? 0) > 0 || $env > 0)
            {
                return true;
            }
        }

        return false;
    }
};
