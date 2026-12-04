<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Support;

use Illuminate\Support\Collection;

/**
 * The novel on disk, read in this order:
 *
 *   TITLE.md            the book's title and byline
 *   SYNOPSIS.md         shown on the contents page until the reader has a bookmark
 *   PR.md, OF.md        front matter: prologue, opening frame
 *   S01/ ... S0n/       sections: TITLE.md, then CH01.md, CH02.md, ...
 *   EP.md, CR.md        back matter: epilogue, then credits
 *
 * Anything else (TOC.md, notes) is not shown to readers.
 */
class Book
{
    private const FRONT_MATTER = ['PR', 'OF'];

    private const BACK_MATTER = ['EP', 'CR'];

    /** @var Collection<int, Chapter>|null */
    private ?Collection $chapters = null;

    /** @var array{title: ?string, byline: ?string}|null */
    private ?array $cover = null;

    public function __construct(private readonly string $content_path) {}

    public function title(): ?string
    {
        return $this->cover()['title'];
    }

    public function byline(): ?string
    {
        return $this->cover()['byline'];
    }

    /**
     * SYNOPSIS.md as Markdown, without its heading (the book's title again).
     */
    public function synopsis(): ?string
    {
        $body = MarkdownPage::read($this->content_path.'/SYNOPSIS.md')?->body;

        return $body !== null && $body !== '' ? $body : null;
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function chapters(): Collection
    {
        if ($this->chapters === null)
        {
            $files = collect(self::FRONT_MATTER)->map(fn (string $code): array => [$code.'.md', null])
                ->merge($this->sectionFiles())
                ->merge(collect(self::BACK_MATTER)->map(fn (string $code): array => [$code.'.md', null]))
                ->filter(fn (array $file): bool => is_file($this->content_path.'/'.$file[0]))
                ->values();

            $this->chapters = $files->map(
                fn (array $file, int $index): Chapter => $this->readChapter($file[0], $file[1], $index + 1),
            );
        }

        return $this->chapters;
    }

    public function find(string $slug): ?Chapter
    {
        return $this->chapters()->first(fn (Chapter $chapter): bool => $chapter->slug === $slug);
    }

    /**
     * @return array{title: ?string, byline: ?string}
     */
    private function cover(): array
    {
        if ($this->cover === null)
        {
            $page = MarkdownPage::read($this->content_path.'/TITLE.md');
            $this->cover = ['title' => $page?->heading, 'byline' => $page?->firstLine()];
        }

        return $this->cover;
    }

    /**
     * @return Collection<int, array{0: string, 1: Section}>
     */
    private function sectionFiles(): Collection
    {
        return collect(glob($this->content_path.'/S[0-9]*', GLOB_ONLYDIR) ?: [])
            ->sort()
            ->flatMap(function (string $folder): array
            {
                $section = $this->readSection($folder);
                $files = glob($folder.'/CH[0-9]*.md') ?: [];
                sort($files);

                return array_map(
                    fn (string $file): array => [basename($folder).'/'.basename($file), $section],
                    $files,
                );
            });
    }

    private function readSection(string $folder): Section
    {
        $key = basename($folder);
        $page = MarkdownPage::read($folder.'/TITLE.md');

        return new Section(
            key: $key,
            label: $page?->heading ?? $key,
            title: $page?->subheading,
            subtitle: $page?->firstLine(),
        );
    }

    private function readChapter(string $file, ?Section $section, int $position): Chapter
    {
        $page = MarkdownPage::read($this->content_path.'/'.$file);
        $slug = strtolower(str_replace(['/', '.md'], ['-', ''], $file));
        $has_label = $page?->subheading !== null;

        return new Chapter(
            slug: $slug,
            position: $position,
            label: $has_label ? $page->heading : null,
            title: ($has_label ? $page->subheading : $page?->heading)
                ?? __('of-our-own::novel.Credits'),
            section: $section,
            body: $page->body ?? '',
        );
    }
}
