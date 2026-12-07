<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Models\User;

final class ConfirmStock
{
    public function __construct(private readonly AdjustStock $adjustStock) {}

    public function handle(InventoryItem $item, User $actor): StockMovement
    {
        return $this->adjustStock->handle(
            $item,
            new AdjustStockData(
                type: MovementType::Confirmation,
                delta: 0,
                reason: 'Stock confirmed',
            ),
            $actor,
        );
    }
}
