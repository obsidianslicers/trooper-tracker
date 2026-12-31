<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use Closure;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\GalacticHolidays\Enums\Holiday;
use TroopTracker\Plugins\GalacticHolidays\Support\AwayMissions;
use TroopTracker\Plugins\GalacticHolidays\Support\CaptainsLog;
use TroopTracker\Plugins\GalacticHolidays\Support\FinalFrontier;
use TroopTracker\Plugins\GalacticHolidays\Support\HolidayCalendar;

/**
 * Takes over the look of the site on a few days a year. It is all drawn in the browser: nothing
 * here writes to the database or touches real events.
 */
class GalacticHolidaysServiceProvider extends PluginServiceProvider
{
    private const MISSIONS_SHOWN = 3;

    protected function registerPlugin(): void
    {
        $this->app->singleton(HolidayCalendar::class);
    }

    public function bootPlugin(): void
    {
        $this->addTakeover();
        $this->addFinalFrontier();

        $this->addSystemCheck(
            'galactic-holidays::plugin.Holiday dates',
            fn (): bool => $this->calendar()->hasValidDates(),
        );
    }

    /**
     * What every day has: an entrance, a moving background, its colors and the footer's buttons.
     */
    private function addTakeover(): void
    {
        foreach ([
            'page.head' => 'galactic-holidays::head',
            'page.scripts' => 'galactic-holidays::stage',
            'footer.bottom' => 'galactic-holidays::controls',
        ] as $slot => $view)
        {
            $this->addToSlot(
                $slot,
                $view,
                data: $this->takeoverData(...),
                when: fn (): bool => $this->current() !== null,
            );
        }

        $this->addToSlot(
            'navbar.brand',
            'galactic-holidays::badge',
            when: fn (): bool => $this->current() === Holiday::ANNIVERSARY,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function takeoverData(): array
    {
        return [
            'holiday' => $this->current(),
            'holiday_date' => $this->calendar()->now()->toDateString(),
            'holiday_ends_at' => $this->calendar()->endsAt()?->getTimestampMs(),
        ];
    }

    /**
     * What April Fools' Day adds: swapped words, a captain's log and joke away missions.
     */
    private function addFinalFrontier(): void
    {
        $this->addFrontierView('page.head', 'head', fn (): array => []);

        $this->addFrontierView('page.scripts', 'scripts', fn (): array => [
            'words' => $this->frontier()->words(),
        ]);

        $this->addFrontierView('page.top', 'bar', fn (): array => [
            'stardate' => $this->frontier()->stardate(),
            'log_entry' => $this->app->make(CaptainsLog::class)->entry(),
        ], order: 10);

        $this->addFrontierView('page.top:events.list', 'away-missions', fn (): array => [
            'missions' => $this->frontier()->showsAwayMissions()
                ? $this->app->make(AwayMissions::class)->pick(self::MISSIONS_SHOWN)
                : [],
        ], order: 20);
    }

    private function addFrontierView(
        string $slot,
        string $view,
        Closure $data,
        int $order = 100,
    ): void {
        $this->addToSlot(
            $slot,
            "galactic-holidays::frontier.{$view}",
            data: $data,
            when: fn (): bool => $this->current() === Holiday::APRIL_FOOLS,
            order: $order,
        );
    }

    private function current(): ?Holiday
    {
        $viewer = Auth::user();

        return $this->calendar()->current($viewer instanceof Trooper ? $viewer : null);
    }

    private function calendar(): HolidayCalendar
    {
        return $this->app->make(HolidayCalendar::class);
    }

    private function frontier(): FinalFrontier
    {
        return $this->app->make(FinalFrontier::class);
    }
}
