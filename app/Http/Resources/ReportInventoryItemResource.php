<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InventoryItem
 */
final class ReportInventoryItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = (new InventoryItemResource($this->resource))->resolve($request);
        $item['branch'] = (new BranchSummaryResource($this->branch))->resolve($request);

        return $item;
    }
}
