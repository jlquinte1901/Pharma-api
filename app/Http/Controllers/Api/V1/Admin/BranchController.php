<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Tenancy\Actions\UpdateBranchStatus;
use App\Domain\Tenancy\Actions\VerifyBranchLocation;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Http\Requests\Admin\AdminBranchIndexRequest;
use App\Http\Requests\Admin\UpdateBranchStatusRequest;
use App\Http\Resources\AdminBranchResource;
use App\Http\Resources\BranchResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BranchController
{
    public function index(AdminBranchIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = Branch::query()
            ->with(['organization', 'hours'])
            ->withCount([
                'inventoryItems',
                'inventoryItems as published_items_count' => fn ($inner) => $inner->where('is_published', true),
                'assignments',
            ]);

        if ($request->filled('organization_id')) {
            $query->where('organization_id', (string) $request->validated('organization_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('verification_status')) {
            $query->where('verification_status', (string) $request->validated('verification_status'));
        }

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';
            $query->where(function ($inner) use ($search): void {
                $inner->where('name', 'ilike', $search)
                    ->orWhere('city_municipality', 'ilike', $search)
                    ->orWhere('province', 'ilike', $search);
            });
        }

        return AdminBranchResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function show(Branch $branch): AdminBranchResource
    {
        return new AdminBranchResource(
            $branch->load(['organization', 'hours'])->loadCount([
                'inventoryItems',
                'inventoryItems as published_items_count' => fn ($inner) => $inner->where('is_published', true),
                'assignments',
            ]),
        );
    }

    public function updateStatus(
        UpdateBranchStatusRequest $request,
        Branch $branch,
        UpdateBranchStatus $updateBranchStatus,
    ): BranchResource {
        /** @var User $actor */
        $actor = $request->user();

        $branch = $updateBranchStatus->handle(
            $branch,
            BranchStatus::from((string) $request->validated('status')),
            $actor,
        );

        return new BranchResource($branch->load('hours'));
    }

    public function verifyLocation(
        Request $request,
        Branch $branch,
        VerifyBranchLocation $verifyBranchLocation,
    ): BranchResource {
        /** @var User $actor */
        $actor = $request->user();

        $branch = $verifyBranchLocation->handle($branch, $actor);

        return new BranchResource($branch->load('hours'));
    }
}
