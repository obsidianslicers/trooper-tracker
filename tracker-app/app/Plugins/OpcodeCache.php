<?php

declare(strict_types=1);

namespace App\Plugins;

/**
 * OPcache only rereads a changed PHP file after opcache.revalidate_freq seconds,
 * so web requests right after a cache rebuild still run the old cached routes or
 * config. Forgetting the files makes the next request load the new ones.
 */
class OpcodeCache
{
    public function forget(string ...$paths): void
    {
        if (!function_exists('opcache_invalidate') || !$this->enabled())
        {
            return;
        }

        foreach ($paths as $path)
        {
            @opcache_invalidate($path, true);
        }
    }

    private function enabled(): bool
    {
        return (bool) ini_get(PHP_SAPI === 'cli' ? 'opcache.enable_cli' : 'opcache.enable');
    }
}
