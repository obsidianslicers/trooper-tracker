<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Http\Controllers\Pages;

use App\Http\Controllers\PageController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use TroopTracker\Plugins\OfOurOwn\Messages\PageData\ShowChapterPageData;

/**
 * One chapter of the novel. Opening it moves the reader's bookmark here.
 */
class ShowChapterController extends PageController
{
    public const BOOKMARK_COOKIE = 'of_our_own_bookmark';

    public function __invoke(string $chapter): Response
    {
        $data = ShowChapterPageData::call(chapter: $chapter);
        abort_if($data === null, 404);

        $this->crumbs->addRoute($data['book_title'] ?? __('of-our-own::novel.Novel'), 'plugins.of-our-own.index');
        $this->crumbs->add($data['chapter']->title);

        return response()
            ->view('of-our-own::chapter', $data)
            ->withCookie(Cookie::make(
                self::BOOKMARK_COOKIE,
                $data['chapter']->slug,
                (int) config('plugins.of-our-own.bookmark_minutes'),
            ));
    }
}
