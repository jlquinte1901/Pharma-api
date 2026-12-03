<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class EmailVerificationController
{
    public function verify(Request $request, string $id, string $hash): Response
    {
        $user = User::query()->find($id);

        abort_if($user === null, 404);

        $expectedHash = sha1($user->getEmailForVerification());

        abort_unless(hash_equals($expectedHash, $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            event(new Verified($user));

            AuditLog::record($user, AuditAction::EMAIL_VERIFIED, $user);
        }

        return response()->noContent();
    }

    public function send(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'data' => ['message' => 'Email address is already verified.'],
            ]);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'data' => ['message' => 'A new verification link has been sent.'],
        ], 202);
    }
}
