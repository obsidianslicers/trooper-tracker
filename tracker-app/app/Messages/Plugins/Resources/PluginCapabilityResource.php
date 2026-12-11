<?php

declare(strict_types=1);

namespace App\Messages\Plugins\Resources;

use App\Enums\PluginCapability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One thing a plugin can do, shown as a chip on its card on the Admin > Plugins page.
 *
 * @mixin PluginCapability
 */
class PluginCapabilityResource extends JsonResource
{
    /**
     * @return array<string, string>
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
            'explanation' => $this->explanation(),
        ];
    }
}
