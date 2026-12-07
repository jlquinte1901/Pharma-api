<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockMovement
 */
final class StockAdjustmentResource extends JsonResource
{
    public function __construct(
        private readonly StockMovement $movement,
        private readonly InventoryItem $item,
    ) {
        parent::__construct($movement);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'movement' => new StockMovementResource($this->movement),
            'item' => new InventoryItemResource($this->item),
        ];
    }
}
