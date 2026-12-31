<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Anniversary50;

use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\Anniversary50\Support\AnniversaryDay;

class Anniversary50ServiceProvider extends PluginServiceProvider
{
    /**
     * After the default 100, so the head script can see whether another takeover is already on.
     */
    private const SLOT_ORDER = 110;

    private const VIEWS = [
        'page.head' => 'anniversary-50::head',
        'page.scripts' => 'anniversary-50::stage',
        'navbar.brand' => 'anniversary-50::badge',
        'footer.bottom' => 'anniversary-50::controls',
    ];

    protected function registerPlugin(): void
    {
        $this->app->singleton(AnniversaryDay::class);
    }

    public function bootPlugin(): void
    {
        foreach (self::VIEWS as $slot => $view)
        {
            $this->addToSlot(
                $slot,
                $view,
                data: fn (): array => $this->viewData(),
                when: fn (): bool => $this->isOn(),
                order: self::SLOT_ORDER,
            );
        }

        $this->addSystemCheck(
            'anniversary-50::plugin.Celebration date',
            fn (): bool => $this->day()->hasValidDate(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        return [
            'anniversary_date' => $this->day()->today(),
            'anniversary_ends_at' => $this->day()->endsAt()?->getTimestampMs(),
        ];
    }

    private function isOn(): bool
    {
        $viewer = Auth::user();

        return $this->day()->isOnFor($viewer instanceof Trooper ? $viewer : null);
    }

    private function day(): AnniversaryDay
    {
        return $this->app->make(AnniversaryDay::class);
    }
}
