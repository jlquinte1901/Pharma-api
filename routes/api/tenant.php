<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Tenant\BranchAssignmentController;
use App\Http\Controllers\Api\V1\Tenant\BranchController;
use App\Http\Controllers\Api\V1\Tenant\CatalogMedicineController;
use App\Http\Controllers\Api\V1\Tenant\CatalogSuggestionController;
use App\Http\Controllers\Api\V1\Tenant\ImportTemplateController;
use App\Http\Controllers\Api\V1\Tenant\InventoryController;
use App\Http\Controllers\Api\V1\Tenant\InventoryImportController;
use App\Http\Controllers\Api\V1\Tenant\InvitationController;
use App\Http\Controllers\Api\V1\Tenant\MembershipController;
use App\Http\Controllers\Api\V1\Tenant\OrganizationController;
use App\Http\Controllers\Api\V1\Tenant\ReportController;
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
                Route::patch('members/{membership}', [MembershipController::class, 'update'])
                    ->name('organizations.members.update');
                Route::delete('members/{membership}', [MembershipController::class, 'destroy'])
                    ->name('organizations.members.destroy');

                Route::get('invitations', [InvitationController::class, 'index'])
                    ->name('organizations.invitations.index');
                Route::post('invitations', [InvitationController::class, 'store'])
                    ->name('organizations.invitations.store');
                Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])
                    ->name('organizations.invitations.destroy');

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

                Route::prefix('branches/{branch}/inventory')->group(function (): void {
                    Route::get('/', [InventoryController::class, 'index'])
                        ->name('inventory.index');
                    Route::post('/', [InventoryController::class, 'store'])
                        ->name('inventory.store');
                    Route::post('bulk-publish', [InventoryController::class, 'bulkPublish'])
                        ->name('inventory.bulk-publish');
                    Route::post('bulk-unpublish', [InventoryController::class, 'bulkUnpublish'])
                        ->name('inventory.bulk-unpublish');
                    Route::get('{item}', [InventoryController::class, 'show'])
                        ->name('inventory.show');
                    Route::patch('{item}', [InventoryController::class, 'update'])
                        ->name('inventory.update');
                    Route::delete('{item}', [InventoryController::class, 'destroy'])
                        ->name('inventory.destroy');
                    Route::post('{item}/adjustments', [InventoryController::class, 'adjustments'])
                        ->middleware('idempotent')
                        ->name('inventory.adjustments');
                    Route::post('{item}/confirm-stock', [InventoryController::class, 'confirmStock'])
                        ->name('inventory.confirm-stock');
                    Route::get('{item}/movements', [InventoryController::class, 'movements'])
                        ->name('inventory.movements');
                    Route::get('{item}/match-candidates', [InventoryController::class, 'matchCandidates'])
                        ->name('inventory.match-candidates');
                    Route::put('{item}/match', [InventoryController::class, 'match'])
                        ->name('inventory.match');
                });

                Route::prefix('branches/{branch}/imports')->name('imports.')->group(function (): void {
                    Route::get('/', [InventoryImportController::class, 'index'])->name('index');
                    Route::post('/', [InventoryImportController::class, 'store'])
                        ->middleware('throttle:tenant-imports')
                        ->name('store');
                    Route::get('{import}', [InventoryImportController::class, 'show'])->name('show');
                    Route::get('{import}/rows', [InventoryImportController::class, 'rows'])->name('rows');
                    Route::patch('{import}/rows/{row}/match', [InventoryImportController::class, 'matchRow'])->name('rows.match');
                    Route::patch('{import}/mapping', [InventoryImportController::class, 'mapping'])->name('mapping');
                    Route::post('{import}/approve', [InventoryImportController::class, 'approve'])->name('approve');
                    Route::post('{import}/cancel', [InventoryImportController::class, 'cancel'])->name('cancel');
                });

                Route::prefix('branches/{branch}/import-templates')->name('import-templates.')->group(function (): void {
                    Route::get('/', [ImportTemplateController::class, 'index'])->name('index');
                    Route::post('/', [ImportTemplateController::class, 'store'])->name('store');
                    Route::delete('{template}', [ImportTemplateController::class, 'destroy'])->name('destroy');
                });

                Route::get('catalog/medicines', [CatalogMedicineController::class, 'index'])
                    ->name('catalog.medicines.index');
                Route::get('catalog/products', [CatalogMedicineController::class, 'products'])
                    ->name('catalog.products.index');
                Route::get('catalog/suggestions', [CatalogSuggestionController::class, 'index'])
                    ->name('catalog.suggestions.index');
                Route::post('catalog/suggestions', [CatalogSuggestionController::class, 'store'])
                    ->name('catalog.suggestions.store');

                Route::prefix('reports')->name('reports.')->group(function (): void {
                    Route::get('summary', [ReportController::class, 'summary'])->name('summary');
                    Route::get('low-stock', [ReportController::class, 'lowStock'])->name('low-stock');
                    Route::get('stale-items', [ReportController::class, 'staleItems'])->name('stale-items');
                    Route::get('movements', [ReportController::class, 'movements'])->name('movements');
                    Route::get('staff-activity', [ReportController::class, 'staffActivity'])->name('staff-activity');
                });

                Route::get('audit-logs', [ReportController::class, 'auditLogs'])
                    ->name('audit-logs.index');
            });
    });
