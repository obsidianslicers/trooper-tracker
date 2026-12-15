<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use TroopTracker\Plugins\Analytics\Services\AnalyticsServices;
use TroopTracker\Plugins\Analytics\Services\Clarity;
use TroopTracker\Plugins\Analytics\Services\PostHog;

class AnalyticsServiceProvider extends PluginServiceProvider
{
    /**
     * Address parameters that can hold a name or an email: searches for a trooper, mostly.
     */
    public const PERSONAL_URL_PARAMETERS = ['search_term', 'q', 'email'];

    protected function registerPlugin(): void
    {
        $this->app->singleton(AnalyticsSettings::class);
        $this->app->singleton(AnalyticsServices::class, function (): AnalyticsServices
        {
            $services = new AnalyticsServices;
            $services->add($this->app->make(PostHog::class));
            $services->add($this->app->make(Clarity::class));

            return $services;
        });
    }

    public function bootPlugin(): void
    {
        $services = $this->app->make(AnalyticsServices::class);

        $this->addToSlot(
            'page.head',
            'analytics::head',
            fn (): array => [
                'analytics_services' => $services->configured(),
                'analytics_options' => $this->options(),
            ],
            fn (): bool => $services->configured() !== [],
        );

        $this->addSystemCheck(
            'analytics::plugin.Analytics service',
            fn (): bool => $services->configured() !== [],
        );
    }

    /**
     * What every service's script gets: how much to hide and who is signed in.
     *
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $settings = $this->app->make(AnalyticsSettings::class);
        $trooper = auth()->user();

        return [
            'maskText' => $settings->maskText(),
            'maskUrlParameters' => self::PERSONAL_URL_PARAMETERS,
            'environment' => (string) $this->app->environment(),
            'identify' => $settings->identifyMembers(),
            'member' => $settings->identifyMembers() && $trooper instanceof Trooper
                ? ['id' => (string) $trooper->id, 'role' => $trooper->membership_role->value]
                : null,
        ];
    }
}
