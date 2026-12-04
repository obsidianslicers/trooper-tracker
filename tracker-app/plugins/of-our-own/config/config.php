<?php

declare(strict_types=1);

// Merged into config('plugins.of-our-own').
return [
    // The folder holding book.json and the chapter files.
    'content_path' => env('OF_OUR_OWN_CONTENT_PATH', dirname(__DIR__).'/content'),

    // How long the reader's bookmark cookie lasts, in minutes (a year).
    'bookmark_minutes' => 60 * 24 * 365,
];
