<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Commands;

use App\Models\Trooper;
use Hyperdrive\Message;
use Illuminate\Support\Facades\DB;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;

/**
 * Adds one question's tokens and estimated cost to the trooper's row for today.
 *
 * @method static void call(Trooper $trooper, array $tokens, float $cost)
 */
final class RecordAssistantUsage extends Message
{
    /**
     * @param  array{input: int, output: int, cache_read: int, cache_write: int}  $tokens
     */
    public function __construct(
        private readonly Trooper $trooper,
        private readonly array $tokens,
        private readonly float $cost,
    ) {}

    public function handle(): void
    {
        $usage = AssistantUsage::query()
            ->where(AssistantUsage::TROOPER_ID, $this->trooper->id)
            ->whereDate(AssistantUsage::USAGE_DATE, now()->toDateString())
            ->first()
            ?? AssistantUsage::create([
                AssistantUsage::TROOPER_ID => $this->trooper->id,
                AssistantUsage::USAGE_DATE => now()->startOfDay(),
            ]);

        AssistantUsage::query()->whereKey($usage->id)->update([
            AssistantUsage::QUESTIONS => DB::raw(AssistantUsage::QUESTIONS.' + 1'),
            AssistantUsage::INPUT_TOKENS => DB::raw(AssistantUsage::INPUT_TOKENS.' + '.(int) $this->tokens['input']),
            AssistantUsage::OUTPUT_TOKENS => DB::raw(AssistantUsage::OUTPUT_TOKENS.' + '.(int) $this->tokens['output']),
            AssistantUsage::CACHE_READ_TOKENS => DB::raw(AssistantUsage::CACHE_READ_TOKENS.' + '.(int) $this->tokens['cache_read']),
            AssistantUsage::CACHE_WRITE_TOKENS => DB::raw(AssistantUsage::CACHE_WRITE_TOKENS.' + '.(int) $this->tokens['cache_write']),
            AssistantUsage::COST => DB::raw(AssistantUsage::COST.' + '.sprintf('%.6F', $this->cost)),
        ]);
    }
}
