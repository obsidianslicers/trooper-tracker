<?php

declare(strict_types=1);

namespace App\Messages\Plugins\Queries;

use Hyperdrive\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Where a plugin deploy asked for from Admin > Plugins stands, read from the files
 * bin/plugins-deploy-requested leaves in the plugin deploy folder.
 *
 * @method static array{
 *     requested_at: ?Carbon,
 *     running_since: ?Carbon,
 *     finished_at: ?Carbon,
 *     succeeded: ?bool,
 *     log: ?string,
 *     runner_seen_at: ?Carbon
 * } call()
 */
final class GetPluginDeployStatus extends Message
{
    /** A run that has said nothing for this long was cut off. */
    public const STALE_AFTER_MINUTES = 30;

    public const LOG_LINES = 40;

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $path = config('plugins.deploy_path');
        $result = $this->readJson($path.'/deploy-result.json');
        $running_since = $this->modifiedAt($path.'/deploy-running');

        if ($running_since?->lt(now()->subMinutes(self::STALE_AFTER_MINUTES)))
        {
            $running_since = null;
        }

        return [
            'requested_at' => $this->requestedAt($path),
            'running_since' => $running_since,
            'finished_at' => $this->parseTime($result['finished_at'] ?? null),
            'succeeded' => isset($result['exit_code']) ? (int) $result['exit_code'] === 0 : null,
            'log' => $this->logTail($path.'/deploy.log'),
            'runner_seen_at' => $this->modifiedAt($path.'/deploy-runner-seen'),
        ];
    }

    private function requestedAt(string $path): ?Carbon
    {
        $request = $this->readJson($path.'/deploy-requested.json');

        if ($request === null)
        {
            return null;
        }

        return $this->parseTime($request['requested_at'] ?? null)
            ?? $this->modifiedAt($path.'/deploy-requested.json');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJson(string $file): ?array
    {
        if (!File::exists($file))
        {
            return null;
        }

        $data = json_decode((string) File::get($file), true);

        return is_array($data) ? $data : [];
    }

    private function modifiedAt(string $file): ?Carbon
    {
        return File::exists($file)
            ? Carbon::createFromTimestamp(File::lastModified($file), config('app.timezone'))
            : null;
    }

    private function parseTime(mixed $value): ?Carbon
    {
        return is_string($value) && $value !== ''
            ? Carbon::parse($value)->setTimezone(config('app.timezone'))
            : null;
    }

    private function logTail(string $file): ?string
    {
        if (!File::exists($file))
        {
            return null;
        }

        $lines = preg_split('/\R/', rtrim((string) File::get($file))) ?: [];

        return implode("\n", array_slice($lines, -self::LOG_LINES));
    }
}
