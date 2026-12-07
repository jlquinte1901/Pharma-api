<?php

declare(strict_types=1);

namespace App\Domain\Inventory\DTOs;

final readonly class MatchInventoryItemData
{
    public function __construct(
        public string $medicineId,
        public ?string $productId = null,
    ) {}
}
