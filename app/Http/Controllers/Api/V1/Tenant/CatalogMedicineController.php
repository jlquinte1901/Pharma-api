<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Queries\MedicineSearchQuery;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Requests\Tenant\MedicineSearchRequest;
use App\Http\Requests\Tenant\ProductIndexRequest;
use App\Http\Resources\MedicineProductResource;
use App\Http\Resources\MedicineResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CatalogMedicineController
{
    public function index(
        MedicineSearchRequest $request,
        Organization $organization,
        MedicineSearchQuery $searchQuery,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $medicines = $searchQuery
            ->query((string) $request->validated('q'))
            ->paginate($perPage)
            ->withQueryString();

        return MedicineResource::collection($medicines);
    }

    public function products(
        ProductIndexRequest $request,
        Organization $organization,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 50);

        $medicine = Medicine::query()->findOrFail((string) $request->validated('medicine_id'));

        $products = $medicine->products()
            ->where('status', ProductStatus::Active->value)
            ->orderBy('brand_name')
            ->paginate($perPage)
            ->withQueryString();

        return MedicineProductResource::collection($products);
    }
}
