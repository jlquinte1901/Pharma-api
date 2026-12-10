<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Public\GeocodeController;
use App\Http\Controllers\Api\V1\Public\MedicineSuggestController;
use App\Http\Controllers\Api\V1\Public\PublicAvailabilityReportController;
use App\Http\Controllers\Api\V1\Public\PublicBranchController;
use App\Http\Controllers\Api\V1\Public\PublicConfigController;
use App\Http\Controllers\Api\V1\Public\PublicSearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')
    ->name('public.')
    ->middleware('public-cache')
    ->group(function (): void {
        Route::get('config', PublicConfigController::class)
            ->middleware('throttle:public-config')
            ->name('config');

        Route::get('geocode', GeocodeController::class)
            ->middleware('throttle:public-geocode')
            ->name('geocode');

        Route::get('medicines/suggest', MedicineSuggestController::class)
            ->middleware('throttle:public-suggest')
            ->name('medicines.suggest');

        Route::get('search', PublicSearchController::class)
            ->middleware('throttle:public-search')
            ->name('search');

        Route::get('branches/nearby', [PublicBranchController::class, 'nearby'])
            ->middleware('throttle:public-nearby')
            ->name('branches.nearby');

        Route::get('branches/{branch}', [PublicBranchController::class, 'show'])
            ->middleware('throttle:public-branch')
            ->name('branches.show');

        Route::post('availability-reports', [PublicAvailabilityReportController::class, 'store'])
            ->middleware('throttle:public-reports')
            ->name('availability-reports.store');
    });
