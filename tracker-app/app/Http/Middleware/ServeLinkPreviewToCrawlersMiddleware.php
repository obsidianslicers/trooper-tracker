<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Messages\Events\PageData\SharedEventPageData;
use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives a link-preview bot (Discord, Facebook, iMessage, ...) the public preview of a
 * members-only page instead of the login redirect, so a pasted event link shows its name.
 *
 * The preview is the same one the Share button's public page shows, so a spoofed user agent
 * sees nothing a logged-out visitor couldn't already. People are never served it.
 */
class ServeLinkPreviewToCrawlersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->isGuestCrawler($request) || !$request->routeIs('events.display'))
        {
            return $next($request);
        }

        $event = $request->route('event');
        $event = $event instanceof Event ? $event : Event::find($event);

        if ($event === null)
        {
            return $next($request);
        }

        return response()->view('pages.shares.event', SharedEventPageData::call(event: $event));
    }

    private function isGuestCrawler(Request $request): bool
    {
        return $request->isMethod('GET')
            && Auth::guest()
            && Str::contains(
                (string) $request->userAgent(),
                config('tracker.link_preview_crawlers', []),
                ignoreCase: true,
            );
    }
}
