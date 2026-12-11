<?php

declare(strict_types=1);

namespace App\Messages\Plugins\Commands;

use Hyperdrive\Message;
use Illuminate\Support\Facades\File;

/**
 * Asks the server to install plugin packages and reconcile plugins now, instead of
 * waiting for the next deploy. The web request only leaves a note: bin/plugins-deploy-requested,
 * run each minute by the deploy user's cron, picks it up and runs bin/plugins-update.
 *
 * @method static void call()
 */
final class RequestPluginDeploy extends Message
{
    public function handle(): void
    {
        $path = config('plugins.deploy_path');

        File::ensureDirectoryExists($path);

        if (File::exists($path.'/deploy-requested.json'))
        {
            return;
        }

        File::put(
            $path.'/deploy-requested.json',
            json_encode(['requested_at' => now()->toIso8601String()], JSON_THROW_ON_ERROR)
        );
    }
}
