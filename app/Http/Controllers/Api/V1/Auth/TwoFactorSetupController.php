<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Http\Requests\Auth\ConfirmTwoFactorRequest;
use App\Http\Requests\Auth\DisableTwoFactorRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;

final class TwoFactorSetupController
{
    public function enable(
        Request $request,
        EnableTwoFactorAuthentication $enableTwoFactorAuthentication,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return response()->json([
                'message' => 'Two factor authentication is already enabled.',
                'code' => 'conflict',
            ], 409);
        }

        $enableTwoFactorAuthentication($user);
        $user->refresh();

        $encryptedSecret = $user->two_factor_secret;

        abort_unless(is_string($encryptedSecret), 500, 'Two factor secret was not generated.');

        return response()->json([
            'data' => [
                'secret' => Fortify::currentEncrypter()->decrypt($encryptedSecret),
                'qr_code_svg' => $user->twoFactorQrCodeSvg(),
                'recovery_codes' => $user->recoveryCodes(),
            ],
        ]);
    }

    public function confirm(
        ConfirmTwoFactorRequest $request,
        ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $confirmTwoFactorAuthentication($user, (string) $request->validated('code'));

        AuditLog::record($user, AuditAction::TWO_FACTOR_CONFIRMED, $user);

        return response()->json([
            'data' => [
                'message' => 'Two factor authentication confirmed.',
                'recovery_codes' => $user->recoveryCodes(),
            ],
        ]);
    }

    public function disable(
        DisableTwoFactorRequest $request,
        DisableTwoFactorAuthentication $disableTwoFactorAuthentication,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        $disableTwoFactorAuthentication($user);

        AuditLog::record($user, AuditAction::TWO_FACTOR_DISABLED, $user);

        return response()->noContent();
    }

    public function recoveryCodes(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->hasEnabledTwoFactorAuthentication(), 404);

        return response()->json([
            'data' => [
                'recovery_codes' => $user->recoveryCodes(),
            ],
        ]);
    }
}
