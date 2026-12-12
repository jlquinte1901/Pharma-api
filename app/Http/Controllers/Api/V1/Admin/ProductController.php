<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Http\Requests\Admin\AdminProductIndexRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\MedicineProductResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductController
{
    public function index(AdminProductIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = MedicineProduct::query();

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', (string) $request->validated('medicine_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';
            $query->where(function ($inner) use ($search): void {
                $inner->where('brand_name', 'ilike', $search)
                    ->orWhere('normalized_brand_name', 'ilike', $search)
                    ->orWhere('barcode', 'ilike', $search);
            });
        }

        return MedicineProductResource::collection(
            $query->orderBy('brand_name')->paginate($perPage)->withQueryString(),
        );
    }

    public function store(
        StoreProductRequest $request,
        Medicine $medicine,
        MedicineNormalizer $normalizer,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        $product = MedicineProduct::query()->create([
            'medicine_id' => $medicine->getKey(),
            'brand_name' => (string) $request->validated('brand_name'),
            'normalized_brand_name' => $normalizer->normalizeName((string) $request->validated('brand_name')),
            'manufacturer' => $request->validated('manufacturer'),
            'pack_size' => $request->validated('pack_size'),
            'pack_unit' => $request->validated('pack_unit'),
            'barcode' => $request->validated('barcode'),
            'status' => $request->filled('status')
                ? ProductStatus::from((string) $request->validated('status'))
                : ProductStatus::Active,
        ]);

        AuditLog::record(
            $actor,
            AuditAction::PRODUCT_CREATED,
            $product,
            [],
            $product->only(['medicine_id', 'brand_name', 'barcode', 'status']),
        );

        return (new MedicineProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateProductRequest $request,
        MedicineProduct $product,
        MedicineNormalizer $normalizer,
    ): MedicineProductResource {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $before = $product->only(['brand_name', 'manufacturer', 'pack_size', 'pack_unit', 'barcode', 'status']);

        if (isset($validated['brand_name'])) {
            $validated['normalized_brand_name'] = $normalizer->normalizeName((string) $validated['brand_name']);
        }

        if (isset($validated['status'])) {
            $validated['status'] = ProductStatus::from((string) $validated['status']);
        }

        $product->fill($validated);

        if ($product->isDirty()) {
            $product->save();

            AuditLog::record(
                $actor,
                AuditAction::PRODUCT_UPDATED,
                $product,
                $before,
                $product->only(array_keys($before)),
            );
        }

        return new MedicineProductResource($product->refresh());
    }
}
