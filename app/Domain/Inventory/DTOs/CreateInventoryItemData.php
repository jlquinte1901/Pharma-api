<?php

declare(strict_types=1);

namespace App\Domain\Inventory\DTOs;

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;

final readonly class CreateInventoryItemData
{
    public function __construct(
        public string $localName,
        public string $unit,
        public int $quantity = 0,
        public ?string $sku = null,
        public ?string $price = null,
        public ?int $lowStockThreshold = null,
        public AvailabilityMode $availabilityMode = AvailabilityMode::Quantity,
        public ?Availability $manualStatus = null,
        public ?string $medicineId = null,
        public ?string $productId = null,
    ) {}
}
