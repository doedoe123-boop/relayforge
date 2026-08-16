<?php

use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('relayforge.key')
    ->group(function (): void {
        Route::post('/events', [EventController::class, 'store'])
            ->middleware('throttle:api')
            ->name('events.store');
    });
