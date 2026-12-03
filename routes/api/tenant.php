<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Tenant\MembershipController;
use App\Http\Controllers\Api\V1\Tenant\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::prefix('tenant')
    ->name('tenant.')
    ->middleware(['auth:sanctum', 'tenant', 'throttle:tenant'])
    ->group(function (): void {
        Route::get('organizations', [OrganizationController::class, 'index'])
            ->name('organizations.index');

        Route::prefix('organizations/{organization}')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [OrganizationController::class, 'show'])
                    ->name('organizations.show');
                Route::patch('/', [OrganizationController::class, 'update'])
                    ->name('organizations.update');

                Route::get('members', [MembershipController::class, 'index'])
                    ->name('organizations.members.index');
                Route::get('members/{membership}', [MembershipController::class, 'show'])
                    ->name('organizations.members.show');
            });
    });
