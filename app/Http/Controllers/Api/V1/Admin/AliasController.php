<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\Actions\ReviewAlias;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Http\Requests\Admin\AdminAliasIndexRequest;
use App\Http\Requests\Admin\ReviewAliasRequest;
use App\Http\Resources\AdminAliasResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AliasController
{
    public function index(AdminAliasIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = MedicineAlias::query()->with(['medicine.products', 'product.medicine']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';
            $query->where('alias', 'ilike', $search);
        }

        return AdminAliasResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function update(
        ReviewAliasRequest $request,
        MedicineAlias $alias,
        ReviewAlias $reviewAlias,
    ): AdminAliasResource {
        /** @var User $actor */
        $actor = $request->user();

        $alias = $reviewAlias->handle(
            $alias,
            AliasStatus::from((string) $request->validated('status')),
            $actor,
        );

        return new AdminAliasResource($alias);
    }
}
