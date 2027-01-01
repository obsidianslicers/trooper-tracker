<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Models\Trooper;
use Illuminate\Support\Facades\Cache;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * A trooper's unviewed forum alerts for the navbar bell, when "Forum alerts in the bell" is on
 * and the trooper's forum account is linked. Kept for two minutes, so the bell asks the forum at
 * most that often, and an unreachable forum adds nothing.
 */
class ForumAlerts
{
    private const CACHE_SECONDS = 120;

    /** @var array<int, array{count: int, alerts: array<int, array{text: string, url: ?string}>, url: string}> */
    private array $loaded = [];

    public function __construct(private readonly XenforoService $xenforo) {}

    /**
     * @return array{count: int, alerts: array<int, array{text: string, url: ?string}>, url: string}
     */
    public function for(?Trooper $trooper): array
    {
        $none = ['count' => 0, 'alerts' => [], 'url' => ''];

        if ($trooper === null || !config('plugins.xenforo.bell_alerts') || !XenforoService::isConfigured())
        {
            return $none;
        }

        return $this->loaded[$trooper->id] ??= Cache::remember(
            'plugins.xenforo.alerts.'.$trooper->id,
            self::CACHE_SECONDS,
            function () use ($trooper, $none): array
            {
                $user_id = $this->xenforo->resolve_user_id_for_trooper($trooper->id);
                $alerts = $user_id === null ? null : $this->xenforo->get_unviewed_alerts($user_id);

                return $alerts === null
                    ? $none
                    : $alerts + ['url' => rtrim((string) config('plugins.xenforo.base_url'), '/').'/account/alerts'];
            },
        );
    }
}
