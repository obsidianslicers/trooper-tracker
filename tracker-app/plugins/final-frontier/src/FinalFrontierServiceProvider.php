<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\FinalFrontier;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\FinalFrontier\Support\AwayMissions;
use TroopTracker\Plugins\FinalFrontier\Support\CaptainsLog;
use TroopTracker\Plugins\FinalFrontier\Support\FoolsDay;

/**
 * April Fools' Day: a starship console look, swapped words and joke away missions, all drawn
 * in the browser. Nothing here writes to the database or touches real events.
 */
class FinalFrontierServiceProvider extends PluginServiceProvider
{
    private const MISSIONS_SHOWN = 3;

    protected function registerPlugin(): void
    {
        $this->app->singleton(FoolsDay::class);
    }

    public function bootPlugin(): void
    {
        $this->addToSlot(
            'page.head',
            'final-frontier::page.head',
            data: fn (): array => ['off_key' => $this->offKey()],
            when: fn (): bool => $this->isActive(),
        );

        $this->addToSlot(
            'page.top',
            'final-frontier::page.bar',
            data: fn (): array => [
                'stardate' => $this->foolsDay()->stardate(),
                'log_entry' => $this->app->make(CaptainsLog::class)->entry(),
            ],
            when: fn (): bool => $this->isActive(),
            order: 10,
        );

        $this->addToSlot(
            'page.top:events.list',
            'final-frontier::page.away-missions',
            data: fn (): array => [
                'missions' => $this->app->make(AwayMissions::class)->pick(self::MISSIONS_SHOWN),
            ],
            when: fn (): bool => $this->isActive() && $this->foolsDay()->showsAwayMissions(),
            order: 20,
        );

        $this->addToSlot(
            'page.scripts',
            'final-frontier::page.scripts',
            data: fn (): array => ['props' => [
                'off_key' => $this->offKey(),
                'words' => $this->words(),
            ]],
            when: fn (): bool => $this->isActive(),
        );
    }

    private function isActive(): bool
    {
        $viewer = Auth::user();

        return $this->foolsDay()->isActive(viewer: $viewer instanceof Trooper ? $viewer : null);
    }

    /**
     * Switching it off lasts until next year's joke.
     */
    private function offKey(): string
    {
        return 'final-frontier-off-'.$this->foolsDay()->local()->year;
    }

    /**
     * @return array<string, string>
     */
    private function words(): array
    {
        $words = __('final-frontier::words');

        return $this->foolsDay()->swapsWords() && is_array($words) ? $words : [];
    }

    private function foolsDay(): FoolsDay
    {
        return $this->app->make(FoolsDay::class);
    }
}
