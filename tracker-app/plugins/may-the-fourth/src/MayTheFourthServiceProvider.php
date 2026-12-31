<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\MayTheFourth;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\MayTheFourth\Enums\Takeover;
use TroopTracker\Plugins\MayTheFourth\Support\TakeoverCalendar;

class MayTheFourthServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->singleton(TakeoverCalendar::class);
    }

    public function bootPlugin(): void
    {
        $views = [
            'page.head' => 'may-the-fourth::head',
            'page.scripts' => 'may-the-fourth::stage',
            'footer.bottom' => 'may-the-fourth::controls',
        ];

        foreach ($views as $slot => $view)
        {
            $this->addToSlot(
                $slot,
                $view,
                data: fn (): array => $this->viewData(),
                when: fn (): bool => $this->takeover() !== null,
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        $calendar = $this->app->make(TakeoverCalendar::class);

        return [
            'takeover' => $this->takeover(),
            'takeover_date' => $calendar->date(),
            'takeover_ends_at' => $calendar->endsAt()?->getTimestampMs(),
        ];
    }

    private function takeover(): ?Takeover
    {
        $viewer = Auth::user();

        return $this->app->make(TakeoverCalendar::class)
            ->current($viewer instanceof Trooper ? $viewer : null);
    }
}
