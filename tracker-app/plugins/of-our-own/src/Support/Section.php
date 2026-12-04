<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Support;

/**
 * One section of the book, from its S0n/TITLE.md: "SECTION I", "RECRUITMENT",
 * "The Scavenger's Bargain".
 */
final readonly class Section
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $title,
        public ?string $subtitle,
    ) {}
}
