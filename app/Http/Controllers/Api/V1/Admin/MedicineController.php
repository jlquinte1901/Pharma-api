<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\Actions\CreateAdminMedicine;
use App\Domain\Catalog\Actions\UpdateMedicine;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Http\Requests\Admin\AdminMedicineIndexRequest;
use App\Http\Requests\Admin\StoreMedicineRequest;
use App\Http\Requests\Admin\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MedicineController
{
    public function index(AdminMedicineIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = Medicine::query()->with(['ingredients', 'products', 'aliases']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('dosage_form')) {
            $query->where('dosage_form', (string) $request->validated('dosage_form'));
        }

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';
            $query->where(function ($inner) use ($search): void {
                $inner->where('generic_name', 'ilike', $search)
                    ->orWhere('normalized_name', 'ilike', $search)
                    ->orWhereHas('products', fn ($product) => $product->where('brand_name', 'ilike', $search))
                    ->orWhereHas('aliases', fn ($alias) => $alias->where('alias', 'ilike', $search));
            });
        }

        return MedicineResource::collection(
            $query->orderBy('generic_name')->paginate($perPage)->withQueryString(),
        );
    }

    public function show(Medicine $medicine): MedicineResource
    {
        return new MedicineResource($medicine->load(['ingredients', 'products', 'aliases']));
    }

    public function store(StoreMedicineRequest $request, CreateAdminMedicine $createMedicine): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $medicine = $createMedicine->handle(
            (string) $request->validated('generic_name'),
            (string) $request->validated('dosage_form'),
            (array) $request->validated('ingredients'),
            $request->has('is_prescription_only') ? $request->boolean('is_prescription_only') : null,
            $request->filled('status')
                ? MedicineStatus::from((string) $request->validated('status'))
                : MedicineStatus::Active,
            $actor,
        );

        return (new MedicineResource($medicine))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMedicineRequest $request,
        Medicine $medicine,
        UpdateMedicine $updateMedicine,
    ): MedicineResource {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $ingredients = isset($validated['ingredients']) ? (array) $validated['ingredients'] : null;

        $medicine = $updateMedicine->handle($medicine, $validated, $ingredients, $actor);

        return new MedicineResource($medicine);
    }
}
