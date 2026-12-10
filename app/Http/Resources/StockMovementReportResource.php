<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockMovement
 */
final class StockMovementReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'type' => $this->type->value,
            'quantity_delta' => $this->quantity_delta,
            'quantity_after' => $this->quantity_after,
            'reason' => $this->reason,
            'item' => [
                'id' => $this->inventoryItem->getKey(),
                'local_name' => $this->inventoryItem->local_name,
            ],
            'branch' => (new BranchSummaryResource($this->inventoryItem->branch))->resolve($request),
            'user' => $this->user !== null
                ? (new UserSummaryResource($this->user))->resolve($request)
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
