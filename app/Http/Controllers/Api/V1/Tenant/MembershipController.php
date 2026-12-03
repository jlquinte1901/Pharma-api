<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\MembershipIndexRequest;
use App\Http\Resources\MembershipResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MembershipController extends Controller
{
    public function index(MembershipIndexRequest $request, Organization $organization): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $memberships = $organization->memberships()
            ->with(['user', 'organization'])
            ->orderBy('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return MembershipResource::collection($memberships);
    }

    public function show(Organization $organization, Membership $membership): MembershipResource
    {
        $this->authorize('view', $membership);

        return new MembershipResource($membership->load(['user', 'organization']));
    }
}
