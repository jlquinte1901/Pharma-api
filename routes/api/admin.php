<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Admin\AliasController;
use App\Http\Controllers\Api\V1\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Api\V1\Admin\CatalogSuggestionController;
use App\Http\Controllers\Api\V1\Admin\MedicineController;
use App\Http\Controllers\Api\V1\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\Api\V1\Admin\PlatformSettingController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\ReportController as AdminReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:sanctum', 'platform-admin', 'require-2fa', 'throttle:admin'])
    ->group(function (): void {
        Route::get('organizations', [AdminOrganizationController::class, 'index'])
            ->name('organizations.index');
        Route::get('organizations/{organization}', [AdminOrganizationController::class, 'show'])
            ->name('organizations.show');
        Route::patch('organizations/{organization}/status', [AdminOrganizationController::class, 'updateStatus'])
            ->name('organizations.status');

        Route::get('branches', [AdminBranchController::class, 'index'])
            ->name('branches.index');
        Route::get('branches/{branch}', [AdminBranchController::class, 'show'])
            ->name('branches.show');
        Route::patch('branches/{branch}/status', [AdminBranchController::class, 'updateStatus'])
            ->name('branches.status');

        Route::post('branches/{branch}/verify-location', [AdminBranchController::class, 'verifyLocation'])
            ->name('branches.verify-location');

        Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
        Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
        Route::get('medicines/{medicine}', [MedicineController::class, 'show'])->name('medicines.show');
        Route::patch('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');

        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::post('medicines/{medicine}/products', [ProductController::class, 'store'])->name('products.store');
        Route::patch('products/{product}', [ProductController::class, 'update'])->name('products.update');

        Route::get('aliases', [AliasController::class, 'index'])->name('aliases.index');
        Route::patch('aliases/{alias}', [AliasController::class, 'update'])->name('aliases.update');

        Route::get('catalog-suggestions', [CatalogSuggestionController::class, 'index'])
            ->name('catalog-suggestions.index');
        Route::post('catalog-suggestions/{suggestion}/resolve', [CatalogSuggestionController::class, 'resolve'])
            ->name('catalog-suggestions.resolve');

        Route::get('reports/summary', [AdminReportController::class, 'summary'])->name('reports.summary');
        Route::get('reports/data-quality', [AdminReportController::class, 'dataQuality'])->name('reports.data-quality');

        Route::get('settings', [PlatformSettingController::class, 'index'])->name('settings.index');
        Route::patch('settings', [PlatformSettingController::class, 'update'])->name('settings.update');
    });
