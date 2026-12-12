<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\MedicineAlias;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MedicineAlias
 */
final class AdminAliasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'alias' => $this->alias,
            'normalized_alias' => $this->normalized_alias,
            'status' => $this->status->value,
            'source' => $this->source->value,
            'medicine' => $this->medicine !== null
                ? (new MedicineSuggestionResource($this->medicine))->resolve($request)
                : null,
            'product' => $this->product !== null
                ? [
                    'id' => $this->product->getKey(),
                    'brand_name' => $this->product->brand_name,
                    'medicine_id' => $this->product->medicine_id,
                ]
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
