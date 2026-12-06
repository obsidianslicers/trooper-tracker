<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

/**
 * Estimates what one Claude response cost from its `usage` block, for the monthly cap.
 */
final class ModelPricing
{
    /**
     * @param  array<string, mixed>  $usage  The response's usage block (API shape).
     */
    public static function cost(string $model, array $usage): float
    {
        $rates = config("plugins.assistant.pricing.{$model}")
            ?? config('plugins.assistant.fallback_pricing');

        $tokens = self::tokens($usage);

        return (
            $tokens['input'] * $rates['input']
            + $tokens['output'] * $rates['output']
            + $tokens['cache_read'] * $rates['cache_read']
            + $tokens['cache_write'] * $rates['cache_write']
        ) / 1_000_000;
    }

    /**
     * @param  array<string, mixed>  $usage
     * @return array{input: int, output: int, cache_read: int, cache_write: int}
     */
    public static function tokens(array $usage): array
    {
        return [
            'input' => (int) ($usage['input_tokens'] ?? 0),
            'output' => (int) ($usage['output_tokens'] ?? 0),
            'cache_read' => (int) ($usage['cache_read_input_tokens'] ?? 0),
            'cache_write' => (int) ($usage['cache_creation_input_tokens'] ?? 0),
        ];
    }
}
