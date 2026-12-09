<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\PageData;

use App\Models\Trooper;
use Hyperdrive\Message;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetWrappedYears;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * The Wrapped page: a card for each year the trooper can watch.
 *
 * @method static array<string, mixed> call(Trooper $trooper)
 */
final class ListWrappedYearsPageData extends Message
{
    public function __construct(private readonly Trooper $trooper) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(WrappedSeason $season): array
    {
        $latest = $season->latestYear();

        return [
            'years' => GetWrappedYears::call(trooper: $this->trooper),
            'featured_year' => $season->featuredYear(),
            'next_opens_on' => $season->opensOn($latest + 1),
        ];
    }
}
