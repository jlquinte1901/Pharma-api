<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Domain\Catalog\Queries\MedicineSearchQuery;
use App\Http\Requests\PublicApi\MedicineSuggestRequest;
use App\Http\Resources\MedicineSuggestionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MedicineSuggestController
{
    public function __invoke(
        MedicineSuggestRequest $request,
        MedicineSearchQuery $searchQuery,
    ): AnonymousResourceCollection {
        $limit = (int) ($request->validated('limit') ?? 10);

        $medicines = $searchQuery
            ->query((string) $request->validated('q'))
            ->limit($limit)
            ->get();

        return MedicineSuggestionResource::collection($medicines);
    }
}
