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
final class PublicMedicineResource extends JsonResource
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
            'id' => $this->getKey(),
            'generic_name' => $this->generic_name,
            'label' => $presenter->label($medicine),
            'strength' => $presenter->strength($medicine),
            'dosage_form' => $this->dosage_form,
        ];
    }
}
