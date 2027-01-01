<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\SystemCheckStatus;
use App\Services\SystemCheckResult;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * System Check row for the forum's TroopTracker add-on, which the forum's Tracker tab needs.
 */
final class AddonVersionCheck
{
    public const string MINIMUM = '1.3.0';

    public function __construct(private readonly XenforoService $xenforo) {}

    public function __invoke(): SystemCheckResult
    {
        $label = (string) __('xenforo::plugin.XenForo add-on 1.3.0 or newer');
        $version = $this->xenforo->get_addon_version();

        if ($version === null)
        {
            return new SystemCheckResult(
                $label,
                SystemCheckStatus::WARN,
                'The forum did not report an add-on version: it runs 1.2.1 or older, or could not be reached.',
            );
        }

        if (version_compare($version, self::MINIMUM, '<'))
        {
            return new SystemCheckResult($label, SystemCheckStatus::WARN, "The forum runs add-on {$version}.");
        }

        return new SystemCheckResult($label, SystemCheckStatus::PASS, "The forum runs add-on {$version}.");
    }
}
