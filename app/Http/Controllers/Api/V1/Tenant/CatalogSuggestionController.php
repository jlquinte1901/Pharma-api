<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Catalog\Actions\SubmitCatalogSuggestion;
use App\Domain\Catalog\DTOs\SubmitCatalogSuggestionData;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Requests\Tenant\CatalogSuggestionIndexRequest;
use App\Http\Requests\Tenant\StoreCatalogSuggestionRequest;
use App\Http\Resources\CatalogSuggestionResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CatalogSuggestionController
{
    public function index(
        CatalogSuggestionIndexRequest $request,
        Organization $organization,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = CatalogSuggestion::query()
            ->where('organization_id', $organization->getKey())
            ->with([
                'submittedBy',
                'resolvedToMedicine.ingredients',
                'resolvedToMedicine.products',
            ]);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        $suggestions = $query->latest()->paginate($perPage)->withQueryString();

        return CatalogSuggestionResource::collection($suggestions);
    }

    public function store(
        StoreCatalogSuggestionRequest $request,
        Organization $organization,
        SubmitCatalogSuggestion $submitCatalogSuggestion,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $suggestion = $submitCatalogSuggestion->handle(
            $organization,
            $user,
            new SubmitCatalogSuggestionData(
                proposedName: (string) $request->validated('proposed_name'),
                strength: (string) $request->validated('strength'),
                dosageForm: (string) $request->validated('dosage_form'),
                brand: $request->validated('brand') !== null ? (string) $request->validated('brand') : null,
                notes: $request->validated('notes') !== null ? (string) $request->validated('notes') : null,
            ),
        );

        return (new CatalogSuggestionResource($suggestion))
            ->response()
            ->setStatusCode(201);
    }
}
