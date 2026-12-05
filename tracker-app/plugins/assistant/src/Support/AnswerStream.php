<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

/**
 * Pulls the answer text out of Claude's structured reply while it streams.
 *
 * The reply is JSON ({"answer": "...", "pages": [...]}) arriving a few characters at a time.
 * Feed each text delta to push(); it returns the newly readable part of the answer string,
 * decoded (escapes resolved), or '' when there is nothing new yet. An escape split across two
 * deltas waits for the rest. The finished reply is still parsed in full afterwards
 * (AssistantPrompt::parseAnswer); this only lets the drawer show the answer as it is written.
 */
final class AnswerStream
{
    private string $buffer = '';

    /** Where the answer's string value starts in the buffer, once the key has been seen. */
    private ?int $start = null;

    /** How far into the buffer the answer has been decoded. */
    private int $position = 0;

    private bool $finished = false;

    public function push(string $delta): string
    {
        if ($this->finished)
        {
            return '';
        }

        $this->buffer .= $delta;

        if ($this->start === null)
        {
            if (preg_match('/"answer"\s*:\s*"/', $this->buffer, $match, PREG_OFFSET_CAPTURE) !== 1)
            {
                return '';
            }

            $this->start = $match[0][1] + strlen($match[0][0]);
            $this->position = $this->start;
        }

        return $this->decode();
    }

    private function decode(): string
    {
        $text = '';
        $length = strlen($this->buffer);

        while ($this->position < $length)
        {
            $char = $this->buffer[$this->position];

            if ($char === '"')
            {
                $this->finished = true;

                return $text;
            }

            if ($char !== '\\')
            {
                // Copy a run of plain bytes (UTF-8 continuation bytes never look like " or \).
                $run = strcspn($this->buffer, '"\\', $this->position);
                $text .= substr($this->buffer, $this->position, $run);
                $this->position += $run;

                continue;
            }

            $escape = $this->escape();

            if ($escape === null)
            {
                break;
            }

            $text .= $escape;
        }

        return $text;
    }

    /**
     * Decodes the escape at the current position, or returns null when it hasn't fully arrived.
     */
    private function escape(): ?string
    {
        $next = $this->buffer[$this->position + 1] ?? null;

        if ($next === null)
        {
            return null;
        }

        if ($next !== 'u')
        {
            $this->position += 2;

            return match ($next)
            {
                'n' => "\n",
                't' => "\t",
                'r' => "\r",
                'b' => "\x08",
                'f' => "\f",
                default => $next, // \" \\ \/
            };
        }

        // \uXXXX, or a surrogate pair 😀: decode with json_decode once all of it is here.
        $sequence = substr($this->buffer, $this->position, 6);

        if (strlen($sequence) < 6)
        {
            return null;
        }

        $code = hexdec(substr($sequence, 2));

        if ($code >= 0xD800 && $code <= 0xDBFF)
        {
            $sequence = substr($this->buffer, $this->position, 12);

            if (strlen($sequence) < 12)
            {
                return null;
            }
        }

        $this->position += strlen($sequence);

        return (string) json_decode('"'.$sequence.'"');
    }
}
