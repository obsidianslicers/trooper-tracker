<?php

declare(strict_types=1);

namespace App\Messages\Plugins\Resources;

use App\Plugins\PluginManifest;
use App\Plugins\PluginSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A field on the Admin > Plugins settings page, as the plugin declares it, with its effective value.
 * Settings that share a group are shown together under its name.
 * A secret never leaves the server: the field is blank and only says one is saved, or comes from
 * the server's environment.
 *
 * @property PluginSetting $resource
 */
class PluginSettingFieldResource extends JsonResource
{
    public function __construct(
        PluginSetting $setting,
        private readonly PluginManifest $manifest,
        private readonly mixed $value,
        private readonly bool $is_saved = false,
        private readonly bool $is_from_environment = false,
    ) {
        parent::__construct($setting);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $setting = $this->resource;

        return [
            'key' => $setting->key,
            'type' => $setting->type,
            'label' => $this->manifest->translate($setting->label),
            'help' => $setting->help !== '' ? $this->manifest->translate($setting->help) : null,
            'group' => $setting->group !== '' ? $this->manifest->translate($setting->group) : null,
            'value' => $this->formValue(),
            'is_saved' => $setting->type === 'secret' && $this->is_saved,
            'is_from_environment' => $this->is_from_environment,
        ];
    }

    private function formValue(): string
    {
        return match ($this->resource->type)
        {
            'secret' => '',
            'boolean' => $this->value ? '1' : '0',
            default => (string) ($this->value ?? ''),
        };
    }
}
