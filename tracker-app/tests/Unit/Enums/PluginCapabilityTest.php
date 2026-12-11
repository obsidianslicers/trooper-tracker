<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\PluginCapability;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class PluginCapabilityTest extends TestCase
{
    public function test_every_capability_has_a_translated_label_and_explanation(): void
    {
        foreach (PluginCapability::cases() as $capability)
        {
            $this->assertTrue(Lang::has('enums.'.$capability->label()), $capability->value);
            $this->assertTrue(Lang::has('admin.'.$capability->explanation()), $capability->value);
        }
    }

    public function test_label_is_short_and_explanation_is_a_sentence(): void
    {
        $this->assertSame('Every page request', PluginCapability::MIDDLEWARE->label());
        $this->assertSame('Runs on every page request.', PluginCapability::MIDDLEWARE->explanation());
        $this->assertSame('Club rosters', PluginCapability::CLUB_DATA->label());
    }
}
