<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Support;

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;

final class InventoryAvailability
{
    public function derive(InventoryItem $item): ?Availability
    {
        if ($item->availability_mode === AvailabilityMode::StatusOnly) {
            return $item->manual_status;
        }

        if ($item->quantity <= 0) {
            return Availability::OutOfStock;
        }

        $threshold = $item->low_stock_threshold
            ?? (int) config('inventory.low_stock.default_threshold', 0);

        return $item->quantity <= $threshold
            ? Availability::Low
            : Availability::InStock;
    }
}
