<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\PageData;

use App\Models\Trooper;
use App\Services\TranslationService;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Messages\Commands\GenerateTrooperWrapped;
use TroopTracker\Plugins\Wrapped\Messages\Resources\WrappedStoryResource;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * One year's Wrapped for the story player. The first watch of a year works its numbers out and
 * keeps them (GenerateTrooperWrapped), much like filling a cache.
 *
 * @method static array<string, mixed> call(Trooper $trooper, int $year)
 */
final class ShowWrappedPageData extends Message
{
    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(TranslationService $translations, WrappedSeason $season): array
    {
        $wrapped = GenerateTrooperWrapped::call(trooper: $this->trooper, year: $this->year);

        return [
            'year' => $this->year,
            'player' => $wrapped === null ? null : [
                'story' => (new WrappedStoryResource($wrapped))->resolve(),
                'close_url' => route('plugins.wrapped.index'),
                'music_url' => $season->musicUrl(),
                'locale' => str_replace('_', '-', app()->getLocale()),
                'messages' => $translations->groups('wrapped::wrapped'),
            ],
        ];
    }
}
