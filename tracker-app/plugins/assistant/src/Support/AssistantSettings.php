<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;

/**
 * The plugin's settings from Admin > Plugins, with the .env and config fallbacks applied.
 */
final class AssistantSettings
{
    public const DEFAULT_MODEL = 'claude-sonnet-5-5';

    public function __construct(private readonly PluginManager $plugins) {}

    public function apiKey(): ?string
    {
        $key = $this->plugins->setting('assistant', 'api_key') ?: config('plugins.assistant.api_key');

        return filled($key) ? (string) $key : null;
    }

    public function model(): string
    {
        $model = trim((string) $this->plugins->setting('assistant', 'model'));

        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    public function monthlyCap(): float
    {
        return max(0.0, (float) ($this->plugins->setting('assistant', 'monthly_cap') ?? 20));
    }

    public function questionsPerMinute(): int
    {
        return max(1, (int) ($this->plugins->setting('assistant', 'questions_per_minute') ?? 5));
    }

    public function showsInNavbar(): bool
    {
        return (bool) ($this->plugins->setting('assistant', 'show_in_navbar') ?? true);
    }

    public function showsOnFaq(): bool
    {
        return (bool) ($this->plugins->setting('assistant', 'show_on_faq') ?? true);
    }

    public function questionsPerDay(): int
    {
        return max(1, (int) ($this->plugins->setting('assistant', 'questions_per_day') ?? 20));
    }

    /**
     * Whether Ask may look up this trooper's own sign-ups and costumes: when the site turns it
     * on, and never for a minor.
     */
    public function readsRecordsOf(Trooper $trooper): bool
    {
        return (bool) ($this->plugins->setting('assistant', 'use_member_records') ?? false)
            && !$trooper->is_minor;
    }
}
