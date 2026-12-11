<?php

declare(strict_types=1);

namespace App\Support;

/**
 * What a chat app or social site shows when a tracker link is pasted (Open Graph and Twitter
 * tags). Crawlers aren't logged in, so a preview may only hold what a logged-out visitor can
 * already see; anything else gets the site's generic preview.
 */
final readonly class LinkPreview
{
    public function __construct(
        public string $title,
        public string $description,
        public string $image_url,
        public string $type = 'website',
        public bool $large_image = false,
    ) {}

    public static function forSite(): self
    {
        return new self(
            title: self::siteName(),
            description: __('shares.Events, sign-ups and troop history for :club members.', [
                'club' => config('app.name'),
            ]),
            image_url: url('img/logo.jpg'),
        );
    }

    public static function siteName(): string
    {
        return __('shares.:club Troop Tracker', ['club' => config('app.name')]);
    }
}
