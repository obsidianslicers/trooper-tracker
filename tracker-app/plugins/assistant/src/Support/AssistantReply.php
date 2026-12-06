<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

use TroopTracker\Plugins\Assistant\Enums\AskOutcome;

/**
 * The result of one question: the outcome, and for an answer its text and the pages to offer.
 */
final class AssistantReply
{
    /**
     * @param  list<array{key: string, label: string, url: string}>  $pages
     */
    public function __construct(
        public readonly AskOutcome $outcome,
        public readonly ?string $answer = null,
        public readonly array $pages = [],
    ) {}

    public static function of(AskOutcome $outcome): self
    {
        return new self($outcome);
    }
}
