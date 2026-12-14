<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineIngredient;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Catalog\Support\MedicinePresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Medicine
 */
final class MedicineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $presenter = app(MedicinePresenter::class);
        $normalizer = app(MedicineNormalizer::class);
        /** @var Medicine $medicine */
        $medicine = $this->resource;

        return [
            'id' => $this->getKey(),
            'generic_name' => $this->generic_name,
            'label' => (string) $presenter->label($medicine),
            'strength' => (string) $presenter->strength($medicine),
            'dosage_form' => $this->dosage_form,
            'status' => $this->status->value,
            'is_prescription_only' => $this->is_prescription_only,
            'ingredients' => $this->ingredients
                ->sortBy('normalized_name')
                ->values()
                ->map(fn (MedicineIngredient $ingredient): array => [
                    'name' => $ingredient->ingredient_name,
                    'strength_value' => $ingredient->strength_value,
                    'strength_unit' => $ingredient->strength_unit,
                    'strength' => (string) $normalizer->formatStrength($ingredient->strength_value, $ingredient->strength_unit),
                ])
                ->all(),
            'products' => MedicineProductResource::collection($this->products),
            'aliases' => $this->aliases->pluck('alias')->values()->all(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
