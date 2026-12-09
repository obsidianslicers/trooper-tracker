<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TroopTracker\Plugins\Wrapped\Messages\PageData\DownloadSquadPhotoPageData;
use TroopTracker\Plugins\Wrapped\Support\WrappedSeason;

/**
 * A squad member's photo from this site, so the story's video can draw it.
 */
class DownloadSquadPhotoController extends Controller
{
    public function __invoke(Request $request, WrappedSeason $season, int $year, int $member): Response
    {
        abort_unless($year >= 2000 && $season->isOpen($year, viewer: $request->user()), 404);

        $photo = DownloadSquadPhotoPageData::call(trooper: $request->user(), year: $year, member: $member);
        abort_if($photo === null, 404);

        return response(base64_decode($photo['content']), 200, [
            'Content-Type' => $photo['type'],
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
