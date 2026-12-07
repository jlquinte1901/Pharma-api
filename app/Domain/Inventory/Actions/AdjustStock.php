<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AdjustStock
{
    public function __construct(private readonly PublishListing $publishListing) {}

    public function handle(InventoryItem $item, AdjustStockData $data, User $actor): StockMovement
    {
        return DB::transaction(function () use ($item, $data, $actor): StockMovement {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::query()
                ->whereKey($item->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $delta = $data->delta ?? 0;

            if ($data->setQuantity !== null) {
                $delta = $data->setQuantity - $locked->quantity;
            }

            $after = $locked->quantity + $delta;

            if ($after < 0) {
                throw new InsufficientStockException('Insufficient stock for this adjustment.');
            }

            $before = $locked->quantity;
            $organization = Organization::query()->findOrFail($locked->organization_id);

            $locked->quantity = $after;
            $locked->last_stock_confirmed_at = now();
            $locked->save();

            $movement = StockMovement::query()->create([
                'inventory_item_id' => $locked->getKey(),
                'type' => $data->type,
                'quantity_delta' => $delta,
                'quantity_after' => $after,
                'reason' => $data->reason,
                'user_id' => $actor->getKey(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                $actor,
                $data->type === MovementType::Confirmation
                    ? AuditAction::INVENTORY_CONFIRMED
                    : AuditAction::INVENTORY_ADJUSTED,
                $locked,
                ['quantity' => $before],
                ['quantity' => $after, 'quantity_delta' => $delta],
                $organization,
            );

            $this->publishListing->handle($locked);

            return $movement;
        });
    }
}
