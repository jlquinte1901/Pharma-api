<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\CatalogSuggestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CatalogSuggestion
 */
final class CatalogSuggestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'proposed_data' => $this->proposed_data,
            'status' => $this->status->value,
            'organization' => $this->whenLoaded(
                'organization',
                fn (): array => (new OrganizationSummaryResource($this->organization))->resolve($request),
            ),
            'submitted_by' => $this->submittedBy !== null
                ? (new UserSummaryResource($this->submittedBy))->resolve($request)
                : null,
            'resolved_by' => $this->whenLoaded(
                'resolvedBy',
                fn (): ?array => $this->resolvedBy !== null
                    ? (new UserSummaryResource($this->resolvedBy))->resolve($request)
                    : null,
            ),
            'resolved_to_medicine' => $this->resolvedToMedicine !== null
                ? new MedicineSuggestionResource($this->resolvedToMedicine)
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
