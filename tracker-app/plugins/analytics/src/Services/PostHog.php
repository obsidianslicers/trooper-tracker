<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics\Services;

use TroopTracker\Plugins\Analytics\AnalyticsSettings;

/**
 * PostHog (posthog.com): pageviews, clicks, funnels and session replay.
 */
final class PostHog implements AnalyticsService
{
    public function __construct(private readonly AnalyticsSettings $settings) {}

    public function configured(): bool
    {
        return $this->settings->posthogKey() !== null;
    }

    public function view(): string
    {
        return 'analytics::services.posthog';
    }

    public function data(): array
    {
        return [
            'analytics_posthog_key' => $this->settings->posthogKey(),
            'analytics_posthog_host' => $this->settings->posthogHost(),
        ];
    }
}
