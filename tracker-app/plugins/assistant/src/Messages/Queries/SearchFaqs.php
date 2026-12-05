<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Models\Faq;
use Hyperdrive\Message;
use Illuminate\Support\Str;

/**
 * The FAQ entries (staff edit them at /admin/faq) that best match a search, best first.
 *
 * A garrison's FAQ is a few dozen entries, so they are scored in PHP: words in the title weigh
 * more than words in the answer. Works the same on MySQL and SQLite.
 *
 * @method static array call(string $query, int $limit = 5)
 */
final class SearchFaqs extends Message
{
    private const STOP_WORDS = [
        'the', 'and', 'for', 'how', 'what', 'where', 'when', 'why', 'who', 'can', 'does', 'did',
        'do', 'is', 'are', 'was', 'my', 'me', 'you', 'your', 'our', 'with', 'from', 'this', 'that',
        'get', 'use', 'into', 'about', 'there', 'have', 'has', 'not', 'any', 'out', 'its', 'it',
    ];

    private const MAX_ANSWER_CHARS = 1200;

    public function __construct(
        private readonly string $query,
        private readonly int $limit = 5,
    ) {}

    /**
     * @return list<array{title: string, section: string, answer: string}>
     */
    public function handle(): array
    {
        $terms = $this->terms($this->query);

        if ($terms === [])
        {
            return [];
        }

        return Faq::query()
            ->with('faq_section')
            ->get()
            ->map(fn (Faq $faq): array => ['faq' => $faq, 'score' => $this->score($faq, $terms)])
            ->filter(fn (array $hit): bool => $hit['score'] > 0)
            ->sortByDesc('score')
            ->take($this->limit)
            ->map(fn (array $hit): array => [
                'title' => $hit['faq']->title,
                'section' => (string) $hit['faq']->faq_section?->label,
                'answer' => Str::limit($this->plain((string) $hit['faq']->description), self::MAX_ANSWER_CHARS),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function terms(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        $terms = array_filter(
            array_map(fn (string $word): string => $this->stem($word), $words),
            fn (string $word): bool => mb_strlen($word) >= 3 && !in_array($word, self::STOP_WORDS, true),
        );

        return array_values(array_unique($terms));
    }

    private function stem(string $word): string
    {
        $length = mb_strlen($word);

        return match (true)
        {
            $length > 4 && str_ends_with($word, 'ies') => mb_substr($word, 0, -3).'y',
            $length > 5 && str_ends_with($word, 'ing') => mb_substr($word, 0, -3),
            $length > 4 && str_ends_with($word, 'ed') => mb_substr($word, 0, -2),
            $length > 3 && str_ends_with($word, 's') && !str_ends_with($word, 'ss') => mb_substr($word, 0, -1),
            default => $word,
        };
    }

    /**
     * @param  list<string>  $terms
     */
    private function score(Faq $faq, array $terms): int
    {
        $title = $this->terms($faq->title);
        $body = $this->terms($this->plain((string) $faq->description));
        $score = 0;

        foreach ($terms as $term)
        {
            $score += in_array($term, $title, true) ? 3 : 0;
            $score += in_array($term, $body, true) ? 1 : 0;
        }

        return $score;
    }

    private function plain(string $markdown): string
    {
        $text = strip_tags(Str::markdown($markdown));

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text)));
    }
}
