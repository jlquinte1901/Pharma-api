<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Support\MedicinePresenter;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Support\FreshnessCalculator;
use App\Domain\Inventory\Support\InventoryAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InventoryItem
 */
final class InventoryItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availability = app(InventoryAvailability::class)->derive($this->resource);
        $freshness = app(FreshnessCalculator::class)->calculate($this->last_stock_confirmed_at);
        $availabilityValue = $availability === null ? null : (string) $availability->value;
        $freshnessValue = (string) $freshness->value;
        $medicine = $this->medicine;
        $product = $this->product;

        return [
            'id' => $this->getKey(),
            'local_name' => $this->local_name,
            'sku' => $this->sku,
            'medicine' => $medicine === null
                ? null
                : [
                    'id' => $medicine->getKey(),
                    'label' => (string) app(MedicinePresenter::class)->label($medicine),
                ],
            'product' => $product === null
                ? null
                : [
                    'id' => $product->getKey(),
                    'brand_name' => $product->brand_name,
                ],
            'match_status' => $this->match_status->value,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'low_stock_threshold' => $this->low_stock_threshold,
            'price' => $this->price === null
                ? null
                : ['amount' => $this->price, 'currency' => 'PHP'],
            'availability_mode' => $this->availability_mode->value,
            'availability' => $availabilityValue,
            'is_published' => $this->is_published,
            'freshness' => $freshnessValue,
            'last_stock_confirmed_at' => $this->last_stock_confirmed_at?->toIso8601String(),
            'not_in_latest_snapshot_at' => $this->not_in_latest_snapshot_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
