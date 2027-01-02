<?php

declare(strict_types=1);

use App\Models\Plugin;
use Illuminate\Database\Migrations\Migration;

/**
 * Thread prefixes became a switch that starts off. A tracker that already labelled its threads
 * with prefix IDs (saved here or in XENFORO_PREFIX_*) keeps them on, so the first save of the
 * settings page doesn't quietly turn them off.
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

        if (array_key_exists('use_prefixes', $settings) || !$this->hasPrefixIds($settings))
        {
            return;
        }

        $settings['use_prefixes'] = true;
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
            $env = 'XENFORO_PREFIX_'.strtoupper($key);

            if ((int) ($settings["prefix_{$key}"] ?? 0) > 0 || (int) env($env, 0) > 0)
            {
                return true;
            }
        }

        return false;
    }
};
