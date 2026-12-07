<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Tenancy\Actions\UpdateOrganizationStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Requests\Admin\UpdateOrganizationStatusRequest;
use App\Http\Resources\OrganizationResource;
use App\Models\User;

final class OrganizationController
{
    public function updateStatus(
        UpdateOrganizationStatusRequest $request,
        Organization $organization,
        UpdateOrganizationStatus $updateOrganizationStatus,
    ): OrganizationResource {
        /** @var User $actor */
        $actor = $request->user();

        $organization = $updateOrganizationStatus->handle(
            $organization,
            OrganizationStatus::from((string) $request->validated('status')),
            $actor,
        );

        return new OrganizationResource($organization);
    }
}
