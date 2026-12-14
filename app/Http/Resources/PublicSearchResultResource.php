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
        /** @var PublicSearchResultData $result */
        $result = $this->resource;

        return [
            'branch' => new PublicBranchResource($result->branch),
            'medicine' => new PublicMedicineResource($result->medicine),
            'product' => $result->product !== null
                ? new PublicProductResource($result->product)
                : null,
            'listing' => $result->listing !== null
                ? new PublicListingResource($result->listing)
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
