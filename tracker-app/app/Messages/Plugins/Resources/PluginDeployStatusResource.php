<?php

declare(strict_types=1);

namespace App\Messages\Plugins\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * The "Deploy plugin changes" card on Admin > Plugins.
 *
 * @mixin array{
 *     requested_at: ?Carbon,
 *     running_since: ?Carbon,
 *     finished_at: ?Carbon,
 *     succeeded: ?bool,
 *     log: ?string,
 *     runner_seen_at: ?Carbon
 * }
 */
class PluginDeployStatusResource extends JsonResource
{
    /** The server's cron runs every minute; quieter than this, it isn't set up. */
    public const RUNNER_SILENT_AFTER_MINUTES = 10;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->resource;
        $state = match (true)
        {
            $status['running_since'] !== null => 'running',
            $status['requested_at'] !== null => 'requested',
            default => 'idle',
        };

        return [
            'state' => $state,
            'message' => $this->message($state, $status),
            'last_run' => $this->lastRun($status),
            'is_runner_missing' => $state === 'requested' && $this->isRunnerMissing($status),
        ];
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function message(string $state, array $status): ?string
    {
        return match ($state)
        {
            'running' => __('admin.Deploying plugin changes since :time.', [
                'time' => $status['running_since']->localFormat('g:ia'),
            ]),
            'requested' => __('admin.Requested at :time. The server starts it within a minute.', [
                'time' => $status['requested_at']->localFormat('g:ia'),
            ]),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array{succeeded: bool, text: string, log: ?string}|null
     */
    private function lastRun(array $status): ?array
    {
        if ($status['finished_at'] === null)
        {
            return null;
        }

        $time = $status['finished_at']->localFormat('M j, Y g:ia');

        return [
            'succeeded' => (bool) $status['succeeded'],
            'text' => $status['succeeded']
                ? __('admin.Last deploy finished :time.', ['time' => $time])
                : __('admin.Last deploy failed :time. Its output is below.', ['time' => $time]),
            'log' => $status['succeeded'] ? null : $status['log'],
        ];
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function isRunnerMissing(array $status): bool
    {
        $seen = $status['runner_seen_at'];

        return $seen === null || $seen->lt(now()->subMinutes(self::RUNNER_SILENT_AFTER_MINUTES));
    }
}
