<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Xenforo\Http\Controllers\Admin\ArchiveForumThreadsController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\Admin\ShowForumBoardsController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\SaveEventTypeForumController;

Route::post('/event-types/{event_type}/forum', SaveEventTypeForumController::class)
    ->name('event-types.forum');

Route::get('/forum-boards', ShowForumBoardsController::class)->name('forum-boards.index');
Route::post('/forum-boards/archive', ArchiveForumThreadsController::class)->name('forum-boards.archive');
