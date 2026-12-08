<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TroopTracker\Plugins\Wrapped\Http\Controllers\Pages\ListWrappedYearsController;
use TroopTracker\Plugins\Wrapped\Http\Controllers\Pages\ShowWrappedController;

// Served under /plugins/wrapped, named plugins.wrapped.*, for signed-in active troopers.

Route::get('/', ListWrappedYearsController::class)->name('index');
Route::get('/{year}', ShowWrappedController::class)->whereNumber('year')->name('show');
