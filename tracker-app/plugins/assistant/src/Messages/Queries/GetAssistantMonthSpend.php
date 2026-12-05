<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use Hyperdrive\Message;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;

/**
 * Estimated US dollars Ask has spent this calendar month, across every trooper.
 *
 * @method static float call()
 */
final class GetAssistantMonthSpend extends Message
{
    public function __construct() {}

    public function handle(): float
    {
        return (float) AssistantUsage::query()
            ->where(AssistantUsage::USAGE_DATE, '>=', now()->startOfMonth()->toDateString())
            ->sum(AssistantUsage::COST);
    }
}
