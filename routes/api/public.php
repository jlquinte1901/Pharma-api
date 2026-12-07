<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Public\GeocodeController;
use App\Http\Controllers\Api\V1\Public\MedicineSuggestController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')
    ->name('public.')
    ->group(function (): void {
        Route::get('geocode', GeocodeController::class)
            ->middleware('throttle:public-geocode')
            ->name('geocode');

        Route::get('medicines/suggest', MedicineSuggestController::class)
            ->middleware('throttle:public-suggest')
            ->name('medicines.suggest');
    });
