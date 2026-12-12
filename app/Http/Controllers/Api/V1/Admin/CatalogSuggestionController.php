<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\Actions\ResolveCatalogSuggestion;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Http\Requests\Admin\AdminSuggestionIndexRequest;
use App\Http\Requests\Admin\ResolveSuggestionRequest;
use App\Http\Resources\CatalogSuggestionResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CatalogSuggestionController
{
    public function index(AdminSuggestionIndexRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = CatalogSuggestion::query()
            ->withoutGlobalScope('organization')
            ->with(['organization', 'submittedBy', 'resolvedBy', 'resolvedToMedicine.ingredients', 'resolvedToMedicine.products']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        return CatalogSuggestionResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function resolve(
        ResolveSuggestionRequest $request,
        CatalogSuggestion $suggestion,
        ResolveCatalogSuggestion $resolveSuggestion,
    ): CatalogSuggestionResource {
        /** @var User $actor */
        $actor = $request->user();

        $suggestion = $resolveSuggestion->handle(
            $suggestion,
            (string) $request->validated('action'),
            $request->filled('medicine_id') ? (string) $request->validated('medicine_id') : null,
            $actor,
        );

        return new CatalogSuggestionResource($suggestion);
    }
}
