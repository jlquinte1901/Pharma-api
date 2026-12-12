<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Tenancy\Actions\UpdateOrganizationStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Requests\Admin\AdminOrganizationIndexRequest;
use App\Http\Requests\Admin\UpdateOrganizationStatusRequest;
use App\Http\Resources\AdminOrganizationResource;
use App\Http\Resources\OrganizationResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrganizationController
{
    public function index(AdminOrganizationIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = Organization::query()
            ->withCount(['branches', 'memberships', 'inventoryItems']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';
            $query->where(function ($inner) use ($search): void {
                $inner->where('name', 'ilike', $search)
                    ->orWhere('declared_business_name', 'ilike', $search)
                    ->orWhere('declared_email', 'ilike', $search);
            });
        }

        return AdminOrganizationResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function show(Organization $organization): AdminOrganizationResource
    {
        return new AdminOrganizationResource(
            $organization->loadCount(['branches', 'memberships', 'inventoryItems']),
        );
    }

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
