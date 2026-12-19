<?php

declare(strict_types=1);

namespace App\Messages\ServiceRecords\PageData;

use App\Messages\ServiceRecords\Resources\RecentAwardResource;
use App\Messages\Troopers\Queries\GetTrooperAwards;
use Hyperdrive\Message;

/**
 * Awards given to troopers lately. The default is the longest range, since clubs give few awards.
 *
 * @method static array<string, mixed> call(?int $days = 360)
 */
final class AwardsPageData extends Message
{
    public function __construct(private readonly ?int $days = 360) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $days = (int) $this->days;

        return [
            'awards' => RecentAwardResource::collection(GetTrooperAwards::call(lookback: $days)),
            'days' => $days,
        ];
    }
}
