<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

final class ForgotPasswordController
{
    public function store(ForgotPasswordRequest $request): JsonResponse
    {
        Password::broker()->sendResetLink([
            'email' => (string) $request->validated('email'),
        ]);

        AuditLog::record(null, AuditAction::PASSWORD_RESET_REQUESTED);

        return response()->json([
            'data' => [
                'message' => 'If that email is registered, a password reset link has been sent.',
            ],
        ], 202);
    }
}
