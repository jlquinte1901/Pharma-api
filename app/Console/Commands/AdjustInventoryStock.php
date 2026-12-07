<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Inventory\Actions\AdjustStock;
use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\InventoryItem;
use App\Models\User;
use Illuminate\Console\Command;

final class AdjustInventoryStock extends Command
{
    protected $signature = 'inventory:adjust
                            {item : Inventory item UUID}
                            {delta : Signed quantity delta}
                            {user : Acting user UUID}
                            {--type=correction : Movement type}
                            {--reason=Console adjustment : Reason}';

    protected $description = 'Apply a stock adjustment through the AdjustStock action (ops/testing helper)';

    public function handle(AdjustStock $adjustStock): int
    {
        $item = InventoryItem::query()->findOrFail((string) $this->argument('item'));
        $user = User::query()->findOrFail((string) $this->argument('user'));

        try {
            $movement = $adjustStock->handle(
                $item,
                new AdjustStockData(
                    type: MovementType::from((string) $this->option('type')),
                    delta: (int) $this->argument('delta'),
                    reason: (string) $this->option('reason'),
                ),
                $user,
            );
        } catch (InsufficientStockException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Movement {$movement->getKey()} applied. Quantity after: {$movement->quantity_after}");

        return self::SUCCESS;
    }
}
