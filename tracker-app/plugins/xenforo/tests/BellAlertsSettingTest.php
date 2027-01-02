<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BellAlertsSettingTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    public function test_the_env_value_decides_until_the_setting_is_saved(): void
    {
        config(['plugins.xenforo.bell_alerts' => false]);

        $this->enableXenforo();

        $this->assertFalse(config('plugins.xenforo.bell_alerts'));
    }
}
