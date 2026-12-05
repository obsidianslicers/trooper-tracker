<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\PageData;

use Hyperdrive\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetAssistantMonthSpend;
use TroopTracker\Plugins\Assistant\Models\AssistantFeedback;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;
use TroopTracker\Plugins\Assistant\Support\AssistantSettings;

/**
 * The staff page: this month's spend against the cap, questions per day, and recent feedback.
 * Usage is shown per day for the whole garrison, never per trooper.
 *
 * @method static array call()
 */
final class AssistantUsagePageData extends Message
{
    public function __construct() {}

    public function handle(AssistantSettings $settings): array
    {
        return [
            'model' => $settings->model(),
            'month_spend' => GetAssistantMonthSpend::call(),
            'monthly_cap' => $settings->monthlyCap(),
            'days' => $this->days(),
            'feedback' => AssistantFeedback::query()->latest()->limit(50)->get(),
        ];
    }

    /**
     * @return Collection<int, object{usage_date: string, questions: int, askers: int, cost: float}>
     */
    private function days(): Collection
    {
        return AssistantUsage::query()
            ->where(AssistantUsage::USAGE_DATE, '>=', now()->subDays(30)->toDateString())
            ->groupBy(AssistantUsage::USAGE_DATE)
            ->orderByDesc(AssistantUsage::USAGE_DATE)
            ->get([
                AssistantUsage::USAGE_DATE,
                DB::raw('SUM('.AssistantUsage::QUESTIONS.') as questions'),
                DB::raw('COUNT(*) as askers'),
                DB::raw('SUM('.AssistantUsage::COST.') as cost'),
            ]);
    }
}
