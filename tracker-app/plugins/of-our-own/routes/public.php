<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\OfOurOwn\Http\Controllers\Pages\ListChaptersController;
use TroopTracker\Plugins\OfOurOwn\Http\Controllers\Pages\ShowChapterController;

// Served under /plugins/of-our-own, named plugins.of-our-own.*, for anyone: the book is public in git.

Route::get('/', ListChaptersController::class)->name('index');
Route::get('/{chapter}', ShowChapterController::class)
    ->where('chapter', '[a-z0-9-]+')
    ->name('chapters.show');
