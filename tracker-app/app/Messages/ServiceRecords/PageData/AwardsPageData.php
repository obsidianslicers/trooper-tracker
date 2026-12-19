<?php

declare(strict_types=1);

namespace App\Messages\ServiceRecords\PageData;

use App\Messages\ServiceRecords\Resources\RecentAwardResource;
use App\Messages\Troopers\Queries\GetTrooperAwards;
use Hyperdrive\Message;

/**
 * Awards given to troopers, a page at a time. Opens on the last 360 days, since clubs give few awards;
 * "all" shows every award ever given.
 *
 * @method static array<string, mixed> call(?string $days = '360')
 */
final class AwardsPageData extends Message
{
    public function __construct(private readonly ?string $days = '360') {}

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $days = $this->days === 'all' ? null : (int) $this->days;

        return [
            'awards' => RecentAwardResource::collection(GetTrooperAwards::call(lookback: $days)),
            'days' => $days,
        ];
    }
}
