<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inventory\Models\PublicListing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PublicListing
 */
final class PublicListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'branch_id' => $this->branch_id,
            'medicine_id' => $this->medicine_id,
            'product_id' => $this->product_id,
            'availability' => $this->availability->value,
            'price' => $this->price === null
                ? null
                : ['amount' => $this->price, 'currency' => 'PHP'],
            'last_stock_confirmed_at' => $this->last_stock_confirmed_at?->toIso8601String(),
            'published_at' => $this->published_at->toIso8601String(),
        ];
    }
}
