<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Actions\UpdateOrganization;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\UpdateOrganizationRequest;
use App\Http\Resources\OrganizationResource;
use App\Http\Resources\OrganizationSummaryResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrganizationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $organizations = $user->organizations()
            ->orderBy('name')
            ->get();

        return OrganizationSummaryResource::collection($organizations);
    }

    public function show(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('view', $organization);

        return new OrganizationResource($organization);
    }

    public function update(
        UpdateOrganizationRequest $request,
        Organization $organization,
        UpdateOrganization $updateOrganization,
    ): OrganizationResource {
        /** @var User $user */
        $user = $request->user();

        $updateOrganization->handle($organization, $request->validated(), $user);

        return new OrganizationResource($organization->refresh());
    }
}
