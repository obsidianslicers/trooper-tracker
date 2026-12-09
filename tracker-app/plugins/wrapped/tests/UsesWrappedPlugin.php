<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Costume;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use App\Plugins\PluginManager;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

trait UsesWrappedPlugin
{
    protected function enableWrapped(array $settings = []): PluginManager
    {
        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('wrapped');

        if ($settings !== [])
        {
            $plugins->updateSettings('wrapped', $settings + $plugins->settings('wrapped'));
        }

        $plugins->load($plugins->findOrFail('wrapped'));

        $this->app->make(Kernel::class)->setArtisan(null);
        Route::getRoutes()->refreshNameLookups();
        Cache::flush();

        return $plugins;
    }

    /**
     * An attended troop: a closed event with one shift.
     *
     * @param  array<string, mixed>  $shift
     */
    protected function troop(
        Trooper $trooper,
        string $starts_at,
        array $shift = [],
        ?Costume $costume = null,
    ): EventTrooper {
        $event = Event::factory()->asClosed()->create($shift['event'] ?? []);
        unset($shift['event']);
        $event_shift = EventShift::factory()->forEvent($event)->create([
            EventShift::SHIFT_STARTS_AT => Carbon::parse($starts_at),
            EventShift::SHIFT_ENDS_AT => Carbon::parse($starts_at)->addHours(3),
        ] + $shift);

        return $this->attend($trooper, $event_shift, $costume);
    }

    protected function attend(
        Trooper $trooper,
        EventShift $shift,
        ?Costume $costume = null,
    ): EventTrooper {
        $factory = EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper($trooper)
            ->asAttended()
            ->state([EventTrooper::IS_HANDLER => false]);

        return ($costume ? $factory->withCostume($costume) : $factory)->create();
    }
}
