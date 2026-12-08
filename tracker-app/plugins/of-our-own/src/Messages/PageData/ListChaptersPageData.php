<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Messages\PageData;

use Hyperdrive\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use TroopTracker\Plugins\OfOurOwn\Support\Book;
use TroopTracker\Plugins\OfOurOwn\Support\Chapter;

/**
 * The contents page: the book's title, its synopsis for a reader who hasn't
 * started, its pages in reading order grouped into runs that share a section,
 * and where the reader's bookmark points.
 *
 * @method static array<string, mixed> call(?string $bookmark = null)
 */
final class ListChaptersPageData extends Message
{
    public function __construct(private readonly ?string $bookmark = null) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Book $book): array
    {
        $chapters = $book->chapters();
        $bookmarked_chapter = $this->bookmark !== null ? $book->find($this->bookmark) : null;

        return [
            'title' => $book->title(),
            'byline' => $book->byline(),
            'synopsis_html' => $bookmarked_chapter === null ? $this->synopsisHtml($book) : null,
            'groups' => $this->groupBySection($chapters),
            'bookmarked_chapter' => $bookmarked_chapter,
        ];
    }

    private function synopsisHtml(Book $book): ?string
    {
        $synopsis = $book->synopsis();

        return $synopsis !== null
            ? Str::markdown($synopsis, ['html_input' => 'strip', 'allow_unsafe_links' => false])
            : null;
    }

    /**
     * @param  Collection<int, Chapter>  $chapters
     * @return Collection<int, Collection<int, Chapter>>
     */
    private function groupBySection(Collection $chapters): Collection
    {
        return $chapters
            ->chunkWhile(fn (Chapter $chapter, int $key, Collection $chunk): bool => $chapter->section?->key === $chunk->last()->section?->key)
            ->map(fn (Collection $chunk): Collection => $chunk->values());
    }
}
