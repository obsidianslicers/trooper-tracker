<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Plugins\Resources;

use App\Enums\PluginCapability;
use App\Messages\Plugins\Resources\PluginCapabilityResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class PluginCapabilityResourceTest extends TestCase
{
    public function test_to_array_sends_the_value_label_and_explanation(): void
    {
        $subject = new PluginCapabilityResource(PluginCapability::WEBHOOKS);

        $this->assertSame([
            'value' => 'webhooks',
            'label' => 'Webhooks',
            'explanation' => 'Receives webhooks from another system.',
        ], $subject->toArray(Request::create('/')));
    }
}
