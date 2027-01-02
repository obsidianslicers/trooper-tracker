<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumThemesController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumTroopersController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumTrooperThemesController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumUpcomingEventsController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ShowForumEventController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ShowForumNextTroopController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ShowForumThreadEventController;
use TroopTracker\Plugins\Xenforo\Http\Middleware\RequireForumKey;

// Served under /plugins/xenforo/forum-api, named plugins.xenforo.forum-api.*, for the forum add-on.
// Read-only, and only with the Forum read key. (The forum sets a trooper's theme through the
// webhooks.xenforo-trooper-theme webhook, which skips CSRF.)

Route::middleware([RequireForumKey::class, 'throttle:240,1'])
    ->prefix('forum-api')
    ->name('forum-api.')
    ->group(function (): void
    {
        Route::get('/events', ListForumUpcomingEventsController::class)->name('events.index');
        Route::get('/events/{event}', ShowForumEventController::class)->name('events.show');
        Route::get('/threads/{thread_id}', ShowForumThreadEventController::class)
            ->whereNumber('thread_id')
            ->name('threads.show');
        Route::get('/next-troop', ShowForumNextTroopController::class)->name('next-troop.show');
        Route::get('/themes', ListForumThemesController::class)->name('themes.index');
        Route::get('/troopers', ListForumTroopersController::class)->name('troopers.index');
        Route::get('/trooper-themes', ListForumTrooperThemesController::class)->name('trooper-themes.index');
    });
