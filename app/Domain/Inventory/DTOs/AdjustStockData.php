<?php

declare(strict_types=1);

namespace App\Domain\Inventory\DTOs;

use App\Domain\Inventory\Enums\MovementType;

final readonly class AdjustStockData
{
    public function __construct(
        public MovementType $type,
        public ?int $delta = null,
        public ?int $setQuantity = null,
        public ?string $reason = null,
    ) {}
}
