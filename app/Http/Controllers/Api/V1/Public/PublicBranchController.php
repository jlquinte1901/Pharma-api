<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Discovery\Support\BestPublicListing;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Http\Requests\PublicApi\NearbyBranchesRequest;
use App\Http\Requests\PublicApi\PublicBranchDetailRequest;
use App\Http\Resources\PublicBranchDetailResource;
use App\Http\Resources\PublicNearbyBranchResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class PublicBranchController
{
    public function nearby(NearbyBranchesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $latitude = (float) $validated['lat'];
        $longitude = (float) $validated['lng'];
        $radius = (float) ($validated['radius_km'] ?? config('public.default_radius_km', 5));

        $cacheKey = 'public-nearby:'.sha1((string) json_encode([
            'lat' => round($latitude, 2),
            'lng' => round($longitude, 2),
            'radius' => $radius,
        ]));

        $data = Cache::remember(
            $cacheKey,
            now()->addSeconds((int) config('public.cache_ttl_seconds', 30)),
            function () use ($latitude, $longitude, $radius): array {
                $branches = $this->branchesNear($latitude, $longitude, $radius);

                return PublicNearbyBranchResource::collection($branches)->resolve(request());
            },
        );

        return response()->json([
            'data' => $data,
            'generated_at' => now()->toIso8601String(),
            'disclaimer' => (string) config('public.disclaimer'),
        ]);
    }

    public function show(
        PublicBranchDetailRequest $request,
        string $branch,
        BestPublicListing $bestPublicListing,
    ): PublicBranchDetailResource {
        $branchModel = Branch::query()
            ->with(['organization', 'hours'])
            ->findOrFail($branch);

        $organization = $branchModel->organization()->first();

        abort_if($organization === null, 404);
        abort_unless(
            $branchModel->status === BranchStatus::Active
            && $organization->status === OrganizationStatus::Active,
            404,
        );

        $medicine = null;
        $best = null;

        if ($request->filled('medicine_id')) {
            $medicine = Medicine::query()
                ->where('status', 'active')
                ->with(['ingredients', 'products'])
                ->find((string) $request->validated('medicine_id'));

            abort_if($medicine === null, 404);

            $listings = PublicListing::query()
                ->with('product')
                ->where('branch_id', $branchModel->getKey())
                ->where('medicine_id', $medicine->getKey())
                ->get();

            $best = $bestPublicListing->select($listings);
        }

        return (new PublicBranchDetailResource($branchModel, $best, $medicine))
            ->additional([
                'generated_at' => now()->toIso8601String(),
                'disclaimer' => (string) config('public.disclaimer'),
            ]);
    }

    /**
     * @return Collection<int, Branch>
     */
    private function branchesNear(float $latitude, float $longitude, float $radius): Collection
    {
        return Branch::query()
            ->join('pharmacy_organizations', 'pharmacy_organizations.id', '=', 'pharmacy_branches.organization_id')
            ->where('pharmacy_organizations.status', OrganizationStatus::Active->value)
            ->whereNull('pharmacy_organizations.deleted_at')
            ->where('pharmacy_branches.status', BranchStatus::Active->value)
            ->whereNull('pharmacy_branches.deleted_at')
            ->whereNotNull('pharmacy_branches.location')
            ->whereRaw(
                'ST_DWithin(pharmacy_branches.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                [$longitude, $latitude, $radius * 1000],
            )
            ->select('pharmacy_branches.*')
            ->selectRaw(
                'ST_Distance(pharmacy_branches.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) / 1000 AS distance_km',
                [$longitude, $latitude],
            )
            ->with(['organization', 'hours'])
            ->orderBy('distance_km')
            ->limit((int) config('public.max_branches', 200))
            ->get();
    }
}
