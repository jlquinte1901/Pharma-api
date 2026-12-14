<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Support\MedicinePresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Medicine
 */
final class MedicineMatchCandidateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $presenter = app(MedicinePresenter::class);
        /** @var Medicine $medicine */
        $medicine = $this->resource;

        return [
            'medicine_id' => $this->getKey(),
            'product_id' => null,
            'label' => (string) $presenter->label($medicine),
            'generic_name' => $this->generic_name,
            'strength' => (string) $presenter->strength($medicine),
            'dosage_form' => $this->dosage_form,
            'brands' => $this->products->pluck('brand_name')->unique()->values()->all(),
            'score' => round((float) ($this->search_score ?? 0), 4),
        ];
    }
}
