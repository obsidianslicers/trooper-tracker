<?php

declare(strict_types=1);

return [
    // Used when no key has been saved on the Admin > Plugins page.
    'api_key' => env('ANTHROPIC_API_KEY'),

    // Spend guardrails. Each answer is at most this long (thinking included); a question at most
    // this many characters; at most this many tool rounds (FAQ searches, rule look-ups) per
    // question; and only the last few exchanges go back to Claude as context. Two rounds of
    // look-ups answer as well as four on a real garrison FAQ, about 1.3 seconds sooner.
    'max_tokens' => (int) env('ASSISTANT_MAX_TOKENS', 1500),
    'max_question_chars' => 500,
    'max_tool_rounds' => 2,
    'history_exchanges' => 3,

    // Seconds to wait for Claude before giving up.
    'timeout' => (float) env('ASSISTANT_TIMEOUT', 45),

    // Some hosts hold back a response until a buffer fills (shared hosting running PHP through
    // FastCGI: 64 KB on DreamHost), so the "Checking..." lines would only show once the answer is
    // done. A number of bytes here adds that much blank padding after each of those lines, which
    // pushes it through. Only the status lines are padded; 0 sends none.
    'stream_padding' => min(max((int) env('ASSISTANT_STREAM_PADDING', 0), 0), 262144),

    // US dollars per million tokens, used to estimate spend for the monthly cap. A model not
    // listed here is costed at the most expensive rate, so the cap still holds.
    'pricing' => [
        'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50, 'cache_read' => 0.01, 'cache_write' => 0.125],
        'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00, 'cache_read' => 0.10, 'cache_write' => 2.50],
        'claude-opus-5-5' => ['input' => 4.00, 'output' => 20.00, 'cache_read' => 0.20, 'cache_write' => 5.00],
    ],
    'fallback_pricing' => ['input' => 10.00, 'output' => 50.00, 'cache_read' => 1.00, 'cache_write' => 12.50],
];
