<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Messages\PageData;

use Hyperdrive\Message;
use Illuminate\Support\Str;
use TroopTracker\Plugins\OfOurOwn\Support\Book;

/**
 * One page of the book rendered from Markdown, with the pages either side of
 * it. Null when there is no such page.
 *
 * @method static array<string, mixed>|null call(string $chapter)
 */
final class ShowChapterPageData extends Message
{
    private const WORDS_PER_MINUTE = 230;

    public function __construct(private readonly string $chapter) {}

    /**
     * @return array<string, mixed>|null
     */
    public function handle(Book $book): ?array
    {
        $chapter = $book->find($this->chapter);
        if ($chapter === null)
        {
            return null;
        }

        $chapters = $book->chapters();
        $previous = $chapters->get($chapter->position - 2);

        return [
            'book_title' => $book->title(),
            'chapter' => $chapter,
            'opens_section' => $chapter->section !== null
                && $previous?->section?->key !== $chapter->section->key,
            'html' => Str::markdown($chapter->body, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
            'minutes' => max(1, (int) round($chapter->words() / self::WORDS_PER_MINUTE)),
            'previous' => $previous,
            'next' => $chapters->get($chapter->position),
        ];
    }
}
