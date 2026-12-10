<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Tenancy\Actions\AcceptInvitation;
use App\Domain\Tenancy\DTOs\AcceptInvitationData;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

final class AcceptInvitationController
{
    public function store(
        AcceptInvitationRequest $request,
        AcceptInvitation $acceptInvitation,
    ): JsonResponse {
        $user = $acceptInvitation->handle(new AcceptInvitationData(
            token: (string) $request->validated('token'),
            name: (string) $request->validated('name'),
            password: (string) $request->validated('password'),
        ));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user->refresh()))
            ->response()
            ->setStatusCode(200);
    }
}
