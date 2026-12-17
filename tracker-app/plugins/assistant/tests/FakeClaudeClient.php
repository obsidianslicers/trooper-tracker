<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use Closure;
use RuntimeException;
use TroopTracker\Plugins\Assistant\Contracts\ClaudeClient;

/**
 * Plays back queued Messages API responses and keeps every request it was sent. When asked to
 * stream, it hands over each text block a few characters at a time, as the real API does.
 */
final class FakeClaudeClient implements ClaudeClient
{
    /** @var list<array<string, mixed>> */
    public array $requests = [];

    /** @var list<array<string, mixed>|RuntimeException> */
    private array $responses = [];

    public function queue(array|RuntimeException ...$responses): self
    {
        array_push($this->responses, ...$responses);

        return $this;
    }

    /** How many characters each streamed text delta carries. */
    public int $chunk_size = 7;

    public function send(array $request, ?Closure $on_text = null): array
    {
        $this->requests[] = $request;
        $response = array_shift($this->responses) ?? throw new RuntimeException('No response queued');

        if ($response instanceof RuntimeException)
        {
            throw $response;
        }

        if ($on_text !== null)
        {
            foreach ($response['content'] as $block)
            {
                if ($block['type'] === 'text')
                {
                    foreach (mb_str_split($block['text'], $this->chunk_size) as $delta)
                    {
                        $on_text($delta);
                    }
                }
            }
        }

        return $response;
    }

    /**
     * @param  list<string>  $pages
     * @param  list<int>|null  $events  Event ids, as the answer has when Ask reads member records.
     * @return array<string, mixed>
     */
    public static function answer(string $answer, array $pages = [], int $input = 1000, int $output = 100, ?array $events = null): array
    {
        $json = ['answer' => $answer, 'pages' => $pages] + ($events === null ? [] : ['events' => $events]);

        return [
            'model' => 'claude-sonnet-5-5',
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => json_encode($json)]],
            'usage' => ['input_tokens' => $input, 'output_tokens' => $output],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function toolCall(string $name, array $input, string $id = 'toolu_1'): array
    {
        return [
            'model' => 'claude-sonnet-5-5',
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $input]],
            'usage' => ['input_tokens' => 800, 'output_tokens' => 40],
        ];
    }
}
