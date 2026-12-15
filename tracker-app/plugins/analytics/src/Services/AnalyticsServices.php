<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics\Services;

/**
 * The analytics services pages can load. PostHog and Clarity are added by this plugin; another
 * plugin can add its own service from its bootPlugin():
 *
 *     app(AnalyticsServices::class)->add(new Matomo(...));
 */
final class AnalyticsServices
{
    /** @var list<AnalyticsService> */
    private array $services = [];

    public function add(AnalyticsService $service): void
    {
        $this->services[] = $service;
    }

    /**
     * @return list<AnalyticsService>
     */
    public function configured(): array
    {
        return array_values(array_filter(
            $this->services,
            fn (AnalyticsService $service): bool => $service->configured(),
        ));
    }
}
