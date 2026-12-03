<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Tenancy\Actions\RegisterOrganizationOwner;
use App\Domain\Tenancy\DTOs\RegisterOrganizationOwnerData;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

final class RegisterController
{
    public function store(RegisterRequest $request, RegisterOrganizationOwner $action): JsonResponse
    {
        $user = $action->handle(new RegisterOrganizationOwnerData(
            name: (string) $request->validated('name'),
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            organizationName: (string) $request->validated('organization_name'),
        ));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user->refresh()))
            ->response()
            ->setStatusCode(201);
    }
}
