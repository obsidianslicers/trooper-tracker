<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Support;

/**
 * A Markdown file split into its leading "# heading" and "## subheading"
 * and the text after them.
 */
final readonly class MarkdownPage
{
    private function __construct(
        public ?string $heading,
        public ?string $subheading,
        public string $body,
    ) {}

    public static function read(string $path): ?self
    {
        if (!is_file($path))
        {
            return null;
        }

        $text = str_replace("\r\n", "\n", ltrim((string) file_get_contents($path), "\u{FEFF}"));
        $heading = self::takeHeading($text, '#');
        $subheading = $heading !== null ? self::takeHeading($text, '##') : null;

        return new self($heading, $subheading, trim($text));
    }

    /**
     * The first line of text after the headings, without Markdown emphasis.
     */
    public function firstLine(): ?string
    {
        $line = trim(strtok($this->body, "\n") ?: '');
        $line = trim($line, "*_ \t");

        return $line !== '' ? $line : null;
    }

    private static function takeHeading(string &$text, string $marks): ?string
    {
        $pattern = '/\A\s*'.preg_quote($marks, '/').'\s+(.+?)\s*(?:\n|\z)/';
        if (preg_match($pattern, $text, $match) !== 1)
        {
            return null;
        }

        $text = substr($text, strlen($match[0]));

        return $match[1];
    }
}
