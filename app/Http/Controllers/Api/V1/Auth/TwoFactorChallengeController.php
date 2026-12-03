<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

final class TwoFactorChallengeController
{
    public function store(TwoFactorChallengeRequest $request): UserResource|JsonResponse
    {
        $loginId = $request->session()->get('login.id');

        if (! is_string($loginId)) {
            return response()->json([
                'message' => 'Two factor authentication session expired.',
                'code' => 'two_factor_required',
            ], 401);
        }

        $user = User::query()->find($loginId);

        if ($user === null || ! $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->forget(['login.id', 'login.remember']);

            return response()->json([
                'message' => 'Two factor authentication session expired.',
                'code' => 'two_factor_required',
            ], 401);
        }

        $recoveryCode = $request->input('recovery_code');
        $valid = false;

        if (is_string($recoveryCode) && $recoveryCode !== '') {
            $valid = in_array($recoveryCode, $user->recoveryCodes(), true);

            if ($valid) {
                $user->replaceRecoveryCode($recoveryCode);
            }
        } else {
            $encryptedSecret = $user->two_factor_secret;

            if (! is_string($encryptedSecret)) {
                throw ValidationException::withMessages([
                    'code' => [__('The provided two factor authentication code was invalid.')],
                ]);
            }

            $secret = Fortify::currentEncrypter()->decrypt($encryptedSecret);
            $valid = app(TwoFactorAuthenticationProvider::class)->verify(
                $secret,
                (string) $request->input('code'),
            );
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => [__('The provided two factor authentication code was invalid.')],
            ]);
        }

        $remember = (bool) $request->session()->get('login.remember', false);

        Auth::guard('web')->login($user, $remember);
        $request->session()->forget(['login.id', 'login.remember']);
        $request->session()->regenerate();

        AuditLog::record($user, AuditAction::LOGIN, $user, [], ['two_factor' => true]);

        return new UserResource($user->refresh());
    }
}
