<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginController
{
    public function store(LoginRequest $request): UserResource|JsonResponse
    {
        $email = (string) $request->validated('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check((string) $request->validated('password'), $user->password)) {
            AuditLog::record(null, AuditAction::LOGIN_FAILED, null, [], [
                'email_hash' => hash('sha256', $email),
            ]);

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->status === UserStatus::Suspended) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $remember = (bool) ($request->validated('remember') ?? false);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $remember,
            ]);
            $request->session()->regenerate();

            return response()->json([
                'message' => 'Two factor authentication required.',
                'code' => 'two_factor_required',
            ], 423);
        }

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        AuditLog::record($user, AuditAction::LOGIN, $user);

        return new UserResource($user->refresh());
    }
}
