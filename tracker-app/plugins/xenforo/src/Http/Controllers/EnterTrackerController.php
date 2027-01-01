<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;

/**
 * Where the forum's Tracker tab points: a signed-in trooper goes straight to the page asked for,
 * anyone else signs in with the forum first and then lands on it.
 */
final class EnterTrackerController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $path = $this->sameSitePath($request->query('to'));

        if (Auth::check())
        {
            return redirect()->to($path);
        }

        $request->session()->put('url.intended', url($path));

        return redirect()->route('auth.oauth-redirect', ['provider' => XenforoLoginProvider::KEY]);
    }

    /**
     * Only a path on this site, so the link can't send anyone elsewhere.
     */
    private function sameSitePath(mixed $to): string
    {
        if (
            !is_string($to)
            || !str_starts_with($to, '/')
            || str_starts_with($to, '//')
            || str_contains($to, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $to) === 1
        ) {
            return '/';
        }

        return $to;
    }
}
