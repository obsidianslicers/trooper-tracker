<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Assistant\Http\Controllers\Commands\AskAssistantController;
use TroopTracker\Plugins\Assistant\Http\Controllers\Commands\RecordFeedbackController;

// Served under /plugins/assistant, named plugins.assistant.*, for signed-in active troopers.

Route::post('/ask', AskAssistantController::class)->name('ask');
Route::post('/feedback', RecordFeedbackController::class)
    ->middleware('throttle:30,1')
    ->name('feedback');
