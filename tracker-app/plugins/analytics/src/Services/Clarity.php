<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics\Services;

use TroopTracker\Plugins\Analytics\AnalyticsSettings;

/**
 * Microsoft Clarity (clarity.microsoft.com): session recordings, heatmaps and rage clicks.
 */
final class Clarity implements AnalyticsService
{
    public function __construct(private readonly AnalyticsSettings $settings) {}

    public function configured(): bool
    {
        return $this->settings->clarityProjectId() !== null;
    }

    public function view(): string
    {
        return 'analytics::services.clarity';
    }

    public function data(): array
    {
        return ['analytics_clarity_project_id' => $this->settings->clarityProjectId()];
    }
}
