<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Auth\AcceptInvitationController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Api\V1\Auth\TwoFactorSetupController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('register', [RegisterController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('auth.register');

    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('auth.login');

    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:two-factor')
        ->name('auth.two-factor-challenge');

    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('auth.password.email');

    Route::post('reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('auth.password.update');

    Route::post('accept-invitation', [AcceptInvitationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('auth.accept-invitation');

    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', MeController::class)->name('auth.me');
        Route::post('logout', LogoutController::class)->name('auth.logout');

        Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::post('two-factor/enable', [TwoFactorSetupController::class, 'enable'])
            ->name('auth.two-factor.enable');
        Route::post('two-factor/confirm', [TwoFactorSetupController::class, 'confirm'])
            ->name('auth.two-factor.confirm');
        Route::delete('two-factor/disable', [TwoFactorSetupController::class, 'disable'])
            ->name('auth.two-factor.disable');
        Route::get('two-factor/recovery-codes', [TwoFactorSetupController::class, 'recoveryCodes'])
            ->name('auth.two-factor.recovery-codes');
    });
});
