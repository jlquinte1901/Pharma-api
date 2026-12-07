<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateInventoryItem
{
    public function __construct(private readonly AdjustStock $adjustStock) {}

    public function handle(
        Organization $organization,
        Branch $branch,
        CreateInventoryItemData $data,
        User $actor,
    ): InventoryItem {
        return DB::transaction(function () use ($organization, $branch, $data, $actor): InventoryItem {
            $item = InventoryItem::query()->create([
                'organization_id' => $organization->getKey(),
                'branch_id' => $branch->getKey(),
                'local_name' => $data->localName,
                'sku' => $data->sku,
                'medicine_id' => $data->medicineId,
                'product_id' => $data->productId,
                'match_status' => $data->medicineId !== null ? MatchStatus::Confirmed : MatchStatus::Unmatched,
                'quantity' => 0,
                'unit' => $data->unit,
                'price' => $data->price,
                'low_stock_threshold' => $data->lowStockThreshold,
                'availability_mode' => $data->availabilityMode,
                'manual_status' => $data->manualStatus,
                'is_published' => false,
                'last_stock_confirmed_at' => null,
                'not_in_latest_snapshot_at' => null,
            ]);

            if ($data->quantity > 0) {
                $this->adjustStock->handle(
                    $item,
                    new AdjustStockData(
                        type: MovementType::Receipt,
                        delta: $data->quantity,
                        reason: 'Initial stock',
                    ),
                    $actor,
                );
            }

            $item->refresh();

            AuditLog::record(
                $actor,
                AuditAction::INVENTORY_CREATED,
                $item,
                [],
                $item->only(['local_name', 'unit', 'quantity', 'match_status', 'is_published']),
                $organization,
            );

            return $item->load(['medicine.ingredients', 'product', 'publicListing']);
        });
    }
}
