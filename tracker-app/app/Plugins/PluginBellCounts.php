<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Models\Trooper;
use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Counts plugins add to the navbar bell's badge, such as unread forum alerts. A count that fails
 * adds nothing and is logged, so a plugin can't break the navbar.
 */
class PluginBellCounts
{
    /**
     * @var array<int, Closure(Trooper): int>
     */
    private array $counts = [];

    /**
     * @param  Closure(Trooper): int  $count
     */
    public function add(Closure $count): void
    {
        $this->counts[] = $count;
    }

    public function total(Trooper $trooper): int
    {
        $total = 0;

        foreach ($this->counts as $count)
        {
            try
            {
                $total += max(0, (int) $count($trooper));
            }
            catch (Throwable $e)
            {
                Log::warning('A plugin bell count failed', ['message' => $e->getMessage()]);
            }
        }

        return $total;
    }
}
