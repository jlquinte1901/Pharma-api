<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Api\V1\Admin\OrganizationController as AdminOrganizationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:sanctum', 'platform-admin', 'require-2fa', 'throttle:admin'])
    ->group(function (): void {
        Route::patch('organizations/{organization}/status', [AdminOrganizationController::class, 'updateStatus'])
            ->name('organizations.status');

        Route::patch('branches/{branch}/status', [AdminBranchController::class, 'updateStatus'])
            ->name('branches.status');

        Route::post('branches/{branch}/verify-location', [AdminBranchController::class, 'verifyLocation'])
            ->name('branches.verify-location');
    });
