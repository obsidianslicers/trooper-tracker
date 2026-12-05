<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TroopTracker\Plugins\Assistant\Support\AnswerStream;

class AnswerStreamTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function answers(): array
    {
        return [
            'plain' => ['Open My account, then the Costumes tab.'],
            'quotes and backslashes' => ['Click "Save" \\ then "Done".'],
            'new lines and tabs' => ["First line.\nSecond\tline."],
            'accents and emoji' => ['Café crème, très bien 👍 — done.'],
        ];
    }

    #[DataProvider('answers')]
    public function test_streams_the_answer_whatever_the_chunk_size(string $answer): void
    {
        $json = json_encode(['answer' => $answer, 'pages' => ['account']]);
        $ascii = json_encode(['answer' => $answer, 'pages' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ([$json, $ascii] as $reply)
        {
            foreach ([1, 2, 3, 5, 13, strlen($reply)] as $size)
            {
                $stream = new AnswerStream;
                $text = '';

                foreach (str_split($reply, $size) as $delta)
                {
                    $text .= $stream->push($delta);
                }

                $this->assertSame($answer, $text, "chunk size {$size}: {$reply}");
            }
        }
    }

    public function test_says_nothing_until_the_answer_starts_and_stops_at_its_end(): void
    {
        $stream = new AnswerStream;

        $this->assertSame('', $stream->push('{"pages": ["account"], '));
        $this->assertSame('', $stream->push('"answer" : '));
        $this->assertSame('Hi', $stream->push('"Hi'));
        $this->assertSame(' there', $stream->push(' there", "extra": "not this"'));
        $this->assertSame('', $stream->push('}'));
    }
}
