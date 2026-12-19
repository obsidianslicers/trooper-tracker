<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Queries;

use App\Messages\Concerns\HasLookback;
use App\Models\Award;
use App\Models\AwardTrooper;
use App\Models\Organization;
use App\Models\Trooper;
use Carbon\Carbon;
use Hyperdrive\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * A page of the awards given to troopers, newest first.
 *
 * Supports lookback filtering by days (int), date string, or Carbon instance; null is all time.
 *
 * @method static LengthAwarePaginator<int, AwardTrooper> call(int|string|Carbon|null $lookback, int $page_size = 25)
 */
final class GetTrooperAwards extends Message
{
    use HasLookback;

    /**
     * Initializes the awards query.
     *
     * @param  int|string|Carbon|null  $lookback  Days to look back (int), date string, or Carbon date; null for all time.
     */
    public function __construct(
        private readonly int|string|Carbon|null $lookback,
        private readonly int $page_size = 25,
    ) {}

    /**
     * Loads award records with related award, organization, and trooper data.
     *
     * @return LengthAwarePaginator<int, AwardTrooper>
     */
    public function handle(): LengthAwarePaginator
    {
        $lookback = $this->parseLookback();

        $award_columns = [Award::ID, Award::NAME, Award::ORGANIZATION_ID];
        $organization_columns = [Organization::ID, Organization::NAME, Organization::IMAGE_PATH_SM];
        $trooper_columns = [Trooper::ID, Trooper::DISPLAY_NAME];

        $relations = [
            'award:'.implode(',', $award_columns),
            'award.organization:'.implode(',', $organization_columns),
            'trooper:'.implode(',', $trooper_columns),
        ];

        return AwardTrooper::with($relations)
            ->when($lookback !== null, fn (Builder $q) => $q->where(AwardTrooper::AWARD_DATE, '>=', $lookback))
            ->orderByDesc(AwardTrooper::AWARD_DATE)
            ->orderByDesc(AwardTrooper::ID)
            ->paginate($this->page_size)
            ->withQueryString();
    }
}
