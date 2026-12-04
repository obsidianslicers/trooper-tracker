<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Support;

/**
 * One page of the book in reading order: a chapter, or front or back matter
 * (credits, prologue, epilogue). The body is Markdown without its headings.
 */
final readonly class Chapter
{
    public function __construct(
        public string $slug,
        public int $position,
        public ?string $label,
        public string $title,
        public ?Section $section,
        public string $body,
    ) {}

    public function words(): int
    {
        return str_word_count($this->body);
    }
}
