<?php

declare(strict_types=1);

namespace App\Plugins;

use InvalidArgumentException;

/**
 * One admin-editable setting declared in a plugin's plugin.json.
 */
final readonly class PluginSetting
{
    public const TYPES = ['text', 'url', 'email', 'number', 'boolean', 'secret'];

    public function __construct(
        public string $key,
        public string $label,
        public string $type,
        public mixed $default,
        public string $help,
        public string $group = '',
        public string $config = '',
    ) {}

    /**
     * Where this setting's environment-backed value lives in the plugin's config/config.php,
     * as a dot path under config("plugins.<slug>"). The setting's own key unless plugin.json
     * names another with "config".
     */
    public function configKey(): string
    {
        return $this->config !== '' ? $this->config : $this->key;
    }

    /**
     * Whether two values are the same once cast to this setting's type, so a form sending back
     * the value it was shown doesn't count as a change.
     */
    public function isSameValue(mixed $a, mixed $b): bool
    {
        $a = $this->cast($a);
        $b = $this->cast($b);

        if ($this->type === 'number' && $a !== null && $b !== null)
        {
            return $a == $b;
        }

        return $a === $b;
    }

    public static function fromArray(array $data): self
    {
        $key = (string) ($data['key'] ?? '');
        $type = (string) ($data['type'] ?? 'text');
        $config = (string) ($data['config'] ?? '');

        if (preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1)
        {
            throw new InvalidArgumentException("Plugin setting key [{$key}] must be snake_case.");
        }

        if (!in_array($type, self::TYPES, true))
        {
            throw new InvalidArgumentException(
                "Plugin setting [{$key}] has unknown type [{$type}]."
            );
        }

        if ($config !== '' && preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)*$/', $config) !== 1)
        {
            throw new InvalidArgumentException(
                "Plugin setting [{$key}] has an invalid config key [{$config}]."
            );
        }

        return new self(
            key: $key,
            label: (string) ($data['label'] ?? $key),
            type: $type,
            default: $data['default'] ?? null,
            help: (string) ($data['help'] ?? ''),
            group: (string) ($data['group'] ?? ''),
            config: $config,
        );
    }

    /**
     * Laravel validation rules for this setting's submitted value.
     *
     * @return array<int, string>
     */
    public function rules(): array
    {
        return match ($this->type)
        {
            'url' => ['nullable', 'url', 'max:2048'],
            'email' => ['nullable', 'email', 'max:255'],
            'number' => ['nullable', 'numeric'],
            'boolean' => ['nullable', 'boolean'],
            default => ['nullable', 'string', 'max:2048'],
        };
    }

    public function cast(mixed $value): mixed
    {
        if ($value === null || $value === '')
        {
            return $this->type === 'boolean' ? false : null;
        }

        return match ($this->type)
        {
            'number' => $value + 0,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => trim((string) $value),
        };
    }
}
