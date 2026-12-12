<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)
    ->middleware('throttle:60,1')
    ->name('health');

require __DIR__.'/api/auth.php';
require __DIR__.'/api/public.php';
require __DIR__.'/api/tenant.php';
require __DIR__.'/api/admin.php';
