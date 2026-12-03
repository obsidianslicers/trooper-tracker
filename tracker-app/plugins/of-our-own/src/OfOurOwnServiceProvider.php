<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn;

use App\Plugins\PluginServiceProvider;
use TroopTracker\Plugins\OfOurOwn\Support\Book;

/**
 * Entry point for the Of Our Own plugin: a menu link, the reader's styles and its
 * loading signal.
 * The pages themselves are in routes/public.php.
 */
class OfOurOwnServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->singleton(
            Book::class,
            fn (): Book => new Book((string) config('plugins.of-our-own.content_path')),
        );
    }

    public function bootPlugin(): void
    {
        $this->addToSlot(
            'navbar.links',
            'of-our-own::navbar.of-our-own-link',
            fn (): array => ['menu_title' => $this->app->make(Book::class)->title()],
        );

        $this->addToSlot('page.head:plugins.of-our-own.*', 'of-our-own::head');
        $this->addToSlot('page.scripts:plugins.of-our-own.*', 'of-our-own::scripts');
    }
}
