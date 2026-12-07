<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Tenant\BranchAssignmentController;
use App\Http\Controllers\Api\V1\Tenant\BranchController;
use App\Http\Controllers\Api\V1\Tenant\CatalogMedicineController;
use App\Http\Controllers\Api\V1\Tenant\CatalogSuggestionController;
use App\Http\Controllers\Api\V1\Tenant\MembershipController;
use App\Http\Controllers\Api\V1\Tenant\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::prefix('tenant')
    ->name('tenant.')
    ->middleware(['auth:sanctum', 'throttle:tenant'])
    ->group(function (): void {
        Route::get('organizations', [OrganizationController::class, 'index'])
            ->middleware('require-2fa')
            ->name('organizations.index');

        Route::prefix('organizations/{organization}')
            ->middleware(['tenant', 'require-2fa'])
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

                Route::get('branches', [BranchController::class, 'index'])
                    ->name('branches.index');
                Route::post('branches', [BranchController::class, 'store'])
                    ->name('branches.store');
                Route::get('branches/{branch}', [BranchController::class, 'show'])
                    ->name('branches.show');
                Route::patch('branches/{branch}', [BranchController::class, 'update'])
                    ->name('branches.update');

                Route::get('branches/{branch}/assignments', [BranchAssignmentController::class, 'index'])
                    ->name('branches.assignments.index');
                Route::post('branches/{branch}/assignments', [BranchAssignmentController::class, 'store'])
                    ->name('branches.assignments.store');
                Route::delete('branches/{branch}/assignments/{assignment}', [BranchAssignmentController::class, 'destroy'])
                    ->name('branches.assignments.destroy');

                Route::get('catalog/medicines', [CatalogMedicineController::class, 'index'])
                    ->name('catalog.medicines.index');
                Route::get('catalog/products', [CatalogMedicineController::class, 'products'])
                    ->name('catalog.products.index');
                Route::get('catalog/suggestions', [CatalogSuggestionController::class, 'index'])
                    ->name('catalog.suggestions.index');
                Route::post('catalog/suggestions', [CatalogSuggestionController::class, 'store'])
                    ->name('catalog.suggestions.store');
            });
    });
