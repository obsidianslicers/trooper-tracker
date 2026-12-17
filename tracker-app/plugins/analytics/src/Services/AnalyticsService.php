<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics\Services;

/**
 * One analytics service a page can load. Its view loads the service's script and registers an
 * adapter with window.TrackerAnalytics (see resources/views/head.blade.php), which the page then
 * drives the same way whatever services are on.
 */
interface AnalyticsService
{
    /** Whether the site has saved what this service needs, such as its project id. */
    public function configured(): bool;

    /** The Blade view that loads the service, such as analytics::services.posthog. */
    public function view(): string;

    /**
     * The view's own data. Keys start with analytics_: slot views also get the page's variables.
     *
     * @return array<string, mixed>
     */
    public function data(): array;
}
