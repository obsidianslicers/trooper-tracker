<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Assistant\Http\Controllers\Pages\ShowAssistantUsageController;

// Served under /plugins/assistant/admin, named plugins.assistant.admin.*, for administrators
// and staff officers.

Route::get('/', ShowAssistantUsageController::class)->name('index');
