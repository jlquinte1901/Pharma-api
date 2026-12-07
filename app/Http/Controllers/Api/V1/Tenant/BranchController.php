<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Actions\CreateBranch;
use App\Domain\Tenancy\Actions\UpdateBranch;
use App\Domain\Tenancy\DTOs\CreateBranchData;
use App\Domain\Tenancy\DTOs\UpdateBranchData;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\BranchIndexRequest;
use App\Http\Requests\Tenant\StoreBranchRequest;
use App\Http\Requests\Tenant\UpdateBranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

final class BranchController extends Controller
{
    public function index(BranchIndexRequest $request, Organization $organization): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = Branch::query()
            ->where('organization_id', $organization->getKey())
            ->with('hours');

        $membership = $user->membershipFor($organization);

        if ($membership?->role === TenantRole::Staff) {
            $query->whereHas('assignments', fn ($assignmentQuery) => $assignmentQuery->where('user_id', $user->getKey()));
        }

        $branches = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return BranchResource::collection($branches);
    }

    public function store(
        StoreBranchRequest $request,
        Organization $organization,
        CreateBranch $createBranch,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $branch = $createBranch->handle(
            $organization,
            new CreateBranchData(
                name: (string) $validated['name'],
                addressLine1: (string) $validated['address_line_1'],
                cityMunicipality: (string) $validated['city_municipality'],
                province: (string) $validated['province'],
                latitude: (float) $validated['latitude'],
                longitude: (float) $validated['longitude'],
                locationSource: LocationSource::from((string) $validated['location_source']),
                addressLine2: isset($validated['address_line_2']) ? (string) $validated['address_line_2'] : null,
                barangay: isset($validated['barangay']) ? (string) $validated['barangay'] : null,
                postalCode: isset($validated['postal_code']) ? (string) $validated['postal_code'] : null,
                country: (string) ($validated['country'] ?? 'PH'),
                phone: isset($validated['phone']) ? (string) $validated['phone'] : null,
                hours: (array) ($validated['hours'] ?? []),
            ),
            $user,
        );

        return (new BranchResource($branch))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Organization $organization, Branch $branch): BranchResource
    {
        $this->authorize('view', $branch);

        return new BranchResource($branch->load('hours'));
    }

    public function update(
        UpdateBranchRequest $request,
        Organization $organization,
        Branch $branch,
        UpdateBranch $updateBranch,
    ): BranchResource {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $attributes = Arr::only($validated, [
            'name',
            'address_line_1',
            'address_line_2',
            'barangay',
            'city_municipality',
            'province',
            'postal_code',
            'country',
            'phone',
        ]);

        $branch = $updateBranch->handle(
            $branch,
            new UpdateBranchData(
                attributes: $attributes,
                hours: $request->has('hours') ? (array) $request->input('hours') : null,
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                locationSource: isset($validated['location_source'])
                    ? LocationSource::from((string) $validated['location_source'])
                    : null,
            ),
            $organization,
            $user,
        );

        return new BranchResource($branch);
    }
}
