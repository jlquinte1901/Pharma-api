<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\MedicineProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin MedicineProduct
 */
final class MedicineProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $packLabel = null;

        if ($this->pack_size !== null) {
            $unit = $this->pack_unit !== null
                ? (in_array($this->pack_unit, ['ml', 'l', 'mg', 'g', 'kg'], true)
                    ? $this->pack_unit
                    : Str::plural($this->pack_unit, $this->pack_size))
                : null;
            $packLabel = trim($this->pack_size.' '.$unit);
        }

        return [
            'id' => $this->getKey(),
            'medicine_id' => $this->medicine_id,
            'brand_name' => $this->brand_name,
            'manufacturer' => $this->manufacturer,
            'pack_size' => $this->pack_size,
            'pack_unit' => $this->pack_unit,
            'pack_label' => $packLabel,
            'barcode' => $this->barcode,
            'status' => $this->status->value,
        ];
    }
}
