<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the forum add-on read tracker data: the X-Tracker-Key header must match the plugin's
 * Forum read key. With no key set, the forum API is off.
 */
final class RequireForumKey
{
    public const HEADER = 'X-Tracker-Key';

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('plugins.xenforo.forum_key', '');
        $given = (string) $request->header(self::HEADER, '');

        if ($key === '' || $given === '' || !hash_equals($key, $given))
        {
            abort(404);
        }

        return $next($request);
    }
}
