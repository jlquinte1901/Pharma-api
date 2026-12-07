<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Inventory\Support\InventoryAvailability;

final class PublishListing
{
    public function __construct(private readonly InventoryAvailability $availability) {}

    public function handle(InventoryItem $item): ?PublicListing
    {
        if (! $item->is_published || $item->medicine_id === null) {
            PublicListing::query()->where('inventory_item_id', $item->getKey())->delete();

            return null;
        }

        $availability = $this->availability->derive($item);

        if ($availability === null) {
            PublicListing::query()->where('inventory_item_id', $item->getKey())->delete();

            return null;
        }

        return PublicListing::query()->updateOrCreate(
            ['inventory_item_id' => $item->getKey()],
            [
                'organization_id' => $item->organization_id,
                'branch_id' => $item->branch_id,
                'medicine_id' => $item->medicine_id,
                'product_id' => $item->product_id,
                'availability' => $availability,
                'price' => $item->price,
                'last_stock_confirmed_at' => $item->last_stock_confirmed_at,
                'published_at' => now(),
            ],
        );
    }
}
