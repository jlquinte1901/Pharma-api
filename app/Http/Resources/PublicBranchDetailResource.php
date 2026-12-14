<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
final class PublicBranchDetailResource extends JsonResource
{
    /**
     * @param  array{listing: PublicListing, rank_tier: int, freshness: Freshness}|null  $bestListing
     */
    public function __construct(
        Branch $branch,
        private readonly ?array $bestListing = null,
        private readonly ?Medicine $medicine = null,
    ) {
        parent::__construct($branch);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = (new PublicBranchResource($this->resource))->toArray($request);

        if ($this->medicine === null) {
            return $data;
        }

        $listing = $this->bestListing['listing'] ?? null;
        $product = $listing?->product;
        $lastConfirmedAt = $listing?->last_stock_confirmed_at?->toIso8601String();

        $data['medicine'] = (new PublicMedicineResource($this->medicine))->resolve();
        $data['product'] = $product !== null
            ? (new PublicProductResource($product))->resolve()
            : null;
        $data['listing'] = $listing !== null
            ? (new PublicListingResource($listing))->resolve()
            : null;
        $data['availability'] = $listing !== null ? (string) $listing->availability->value : 'not_listed';
        $data['freshness'] = $this->bestListing !== null
            ? (string) $this->bestListing['freshness']->value
            : null;
        $data['last_confirmed_at'] = $lastConfirmedAt === null ? null : (string) $lastConfirmedAt;
        $data['price'] = $listing?->price !== null
            ? ['amount' => (string) $listing->price, 'currency' => 'PHP']
            : null;

        return $data;
    }
}
