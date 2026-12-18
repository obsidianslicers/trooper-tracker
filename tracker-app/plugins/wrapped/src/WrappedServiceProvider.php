<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\Wrapped\Console\NotifyTroopersCommand;
use TroopTracker\Plugins\Wrapped\Messages\Queries\HasTrooperWrapped;
use TroopTracker\Plugins\Wrapped\Notifications\WrappedReadyNotification;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

class WrappedServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->singleton(WrappedSeason::class);
    }

    public function bootPlugin(): void
    {
        $this->commands([NotifyTroopersCommand::class]);

        $this->schedule(function (Schedule $schedule): void
        {
            $schedule->command(NotifyTroopersCommand::class)
                ->dailyAt('10:00')
                ->withoutOverlapping()
                ->runInBackground();
        });

        $this->addNotificationCategory(
            WrappedReadyNotification::CATEGORY,
            'wrapped::plugin.Your Wrapped is ready',
        );

        // Wide screens show it in the menu; narrow ones beside the menu button, never folded away.
        foreach (['navbar.start' => false, 'navbar.compact' => true] as $slot => $compact)
        {
            $this->addToSlot(
                $slot,
                'wrapped::navbar.wrapped-link',
                data: fn (): array => ['year' => $this->featuredYear(), 'compact' => $compact],
                when: fn (): bool => $this->isMember() && $this->featuredYear() !== null,
            );
        }

        $this->addToSlot(
            'page.bottom',
            'wrapped::page.replay-button',
            data: fn (): array => ['year' => $this->featuredYear()],
            when: fn (): bool => $this->showsReplayButton(),
        );

        $this->addToSlot(
            'service-records.trooper.actions',
            'wrapped::service-records.wrapped-button',
            when: fn (array $context): bool => Auth::id() === $context['trooper']->id,
        );
    }

    /**
     * In season, on every page but the Wrapped pages, for troopers who have one to watch.
     */
    private function showsReplayButton(): bool
    {
        $year = $this->featuredYear();

        return $year !== null
            && $this->isMember()
            && !request()->routeIs('plugins.wrapped.*')
            && HasTrooperWrapped::call(trooper: Auth::user(), year: $year);
    }

    private function featuredYear(): ?int
    {
        $viewer = Auth::user();

        return $this->season()->featuredYear(viewer: $viewer instanceof Trooper ? $viewer : null);
    }

    private function season(): WrappedSeason
    {
        return $this->app->make(WrappedSeason::class);
    }

    /**
     * The pages are for signed-in, active troopers only, the same ones its routes accept. Until
     * a trooper finishes account setup, every page sends them back to it, so no link shows yet.
     */
    private function isMember(): bool
    {
        $trooper = Auth::user();

        return $trooper instanceof Trooper
            && $trooper->is_active
            && $trooper->setup_completed_at !== null;
    }
}
