<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics;

use App\Plugins\PluginManager;

/**
 * The plugin's settings, each service's id falling back to its .env value when nothing is saved.
 */
final class AnalyticsSettings
{
    public const POSTHOG_US_HOST = 'https://us.i.posthog.com';

    public function __construct(private readonly PluginManager $plugins) {}

    public function posthogKey(): ?string
    {
        return $this->value('posthog_key');
    }

    public function posthogHost(): string
    {
        return rtrim($this->value('posthog_host') ?? self::POSTHOG_US_HOST, '/');
    }

    public function clarityProjectId(): ?string
    {
        return $this->value('clarity_project_id');
    }

    public function maskText(): bool
    {
        return (bool) $this->plugins->setting('analytics', 'mask_text', true);
    }

    public function identifyMembers(): bool
    {
        return (bool) $this->plugins->setting('analytics', 'identify_members', true);
    }

    private function value(string $key): ?string
    {
        $value = $this->plugins->setting('analytics', $key);

        if (blank($value))
        {
            $value = config("plugins.analytics.{$key}");
        }

        return blank($value) ? null : trim((string) $value);
    }
}
