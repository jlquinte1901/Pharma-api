<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Discovery\DTOs\PublicSearchResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PublicSearchResultData
 */
final class PublicSearchResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var PublicSearchResultData|array<string, mixed> $result */
        $result = $this->resource;

        // Cached searches are plain arrays so they survive serializable_classes=false.
        if (is_array($result)) {
            return $result;
        }

        return [
            'branch' => (new PublicBranchResource($result->branch))->resolve($request),
            'medicine' => (new PublicMedicineResource($result->medicine))->resolve($request),
            'product' => $result->product !== null
                ? (new PublicProductResource($result->product))->resolve($request)
                : null,
            'listing' => $result->listing !== null
                ? (new PublicListingResource($result->listing))->resolve($request)
                : null,
            'rank_tier' => $result->rankTier,
            'availability' => $result->availability,
            'freshness' => $result->freshness?->value,
            'distance_km' => $result->distanceKm,
            'last_confirmed_at' => $result->lastConfirmedAt?->toIso8601String(),
            'price' => $result->price,
            'is_open_now' => $result->isOpenNow,
        ];
    }
}
