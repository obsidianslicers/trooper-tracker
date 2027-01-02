<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Models\Trooper;
use App\Plugins\PluginBellCounts;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class PluginBellCountsTest extends TestCase
{
    public function test_total_adds_every_plugins_count(): void
    {
        $subject = new PluginBellCounts;
        $subject->add(fn (Trooper $trooper): int => 2);
        $subject->add(fn (Trooper $trooper): int => 3);

        $this->assertSame(5, $subject->total(new Trooper));
    }

    public function test_total_skips_a_count_that_fails_or_goes_below_zero(): void
    {
        Log::spy();
        $subject = new PluginBellCounts;
        $subject->add(fn (Trooper $trooper): int => throw new RuntimeException('forum down'));
        $subject->add(fn (Trooper $trooper): int => -4);
        $subject->add(fn (Trooper $trooper): int => 1);

        $this->assertSame(1, $subject->total(new Trooper));
        Log::shouldHaveReceived('warning')->once();
    }
}
