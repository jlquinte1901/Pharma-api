<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Actions\RemoveOrganizationMember;
use App\Domain\Tenancy\Actions\UpdateOrganizationMember;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\MembershipIndexRequest;
use App\Http\Requests\Tenant\UpdateMemberRequest;
use App\Http\Resources\MembershipResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MembershipController extends Controller
{
    public function index(MembershipIndexRequest $request, Organization $organization): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $memberships = $organization->memberships()
            ->with(['user', 'organization', 'branchAssignments'])
            ->orderBy('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return MembershipResource::collection($memberships);
    }

    public function show(Organization $organization, Membership $membership): MembershipResource
    {
        $this->authorize('view', $membership);

        return new MembershipResource($membership->load(['user', 'organization', 'branchAssignments']));
    }

    public function update(
        UpdateMemberRequest $request,
        Organization $organization,
        Membership $membership,
        UpdateOrganizationMember $updateOrganizationMember,
    ): MembershipResource {
        /** @var User $user */
        $user = $request->user();

        $membership = $updateOrganizationMember->handle(
            $organization,
            $membership,
            $request->filled('role') ? TenantRole::from((string) $request->validated('role')) : null,
            $request->has('branch_ids') ? (array) $request->input('branch_ids') : null,
            $user,
        );

        return new MembershipResource($membership->load(['user', 'organization', 'branchAssignments']));
    }

    public function destroy(
        Request $request,
        Organization $organization,
        Membership $membership,
        RemoveOrganizationMember $removeOrganizationMember,
    ): Response {
        $this->authorize('manageStaff', $organization);

        /** @var User $user */
        $user = $request->user();
        $removeOrganizationMember->handle($organization, $membership, $user);

        return response()->noContent();
    }
}
