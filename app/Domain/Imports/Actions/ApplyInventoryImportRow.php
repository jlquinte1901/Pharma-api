<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Inventory\Actions\AdjustStock;
use App\Domain\Inventory\Actions\CreateInventoryItem;
use App\Domain\Inventory\Actions\UpdateInventoryItem;
use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

final class ApplyInventoryImportRow
{
    public function __construct(
        private readonly CreateInventoryItem $createInventoryItem,
        private readonly UpdateInventoryItem $updateInventoryItem,
        private readonly AdjustStock $adjustStock,
    ) {}

    public function handle(InventoryImport $import, InventoryImportRow $row, User $actor): ?InventoryItem
    {
        if (! in_array($row->action, [ImportRowAction::Create, ImportRowAction::Update], true)) {
            return null;
        }

        $data = $row->normalized_data;

        if ($data === null) {
            return null;
        }

        $organization = Organization::query()->findOrFail($import->organization_id);
        $branch = Branch::query()->findOrFail($import->branch_id);
        $availabilityMode = AvailabilityMode::from((string) $data['availability_mode']);
        $manualStatus = isset($data['manual_status'])
            ? Availability::from((string) $data['manual_status'])
            : null;

        $mappedFields = array_map('strval', (array) ($data['mapped_fields'] ?? []));
        $attributes = [
            'local_name' => (string) $data['local_name'],
            'unit' => (string) $data['unit'],
            'availability_mode' => $availabilityMode,
            'manual_status' => $manualStatus,
            'not_in_latest_snapshot_at' => null,
        ];

        foreach (['sku', 'price', 'low_stock_threshold'] as $field) {
            if (in_array($field, $mappedFields, true)) {
                $attributes[$field] = $data[$field] ?? null;
            }
        }

        if ($row->match_status === MatchStatus::Confirmed) {
            $attributes['medicine_id'] = $row->matched_medicine_id;
            $attributes['product_id'] = $row->matched_product_id;
            $attributes['match_status'] = MatchStatus::Confirmed;
        }

        $item = $this->findExisting($import, $row, $data);

        if ($item === null) {
            $item = $this->createInventoryItem->handle(
                $organization,
                $branch,
                new CreateInventoryItemData(
                    localName: (string) $data['local_name'],
                    unit: (string) $data['unit'],
                    quantity: $availabilityMode === AvailabilityMode::Quantity ? (int) ($data['quantity'] ?? 0) : 0,
                    sku: in_array('sku', $mappedFields, true) ? ($data['sku'] ?? null) : null,
                    price: in_array('price', $mappedFields, true) ? ($data['price'] ?? null) : null,
                    lowStockThreshold: in_array('low_stock_threshold', $mappedFields, true)
                        ? ($data['low_stock_threshold'] ?? null)
                        : null,
                    availabilityMode: $availabilityMode,
                    manualStatus: $manualStatus,
                    medicineId: $row->match_status === MatchStatus::Confirmed ? $row->matched_medicine_id : null,
                    productId: $row->match_status === MatchStatus::Confirmed ? $row->matched_product_id : null,
                ),
                $actor,
            );

            $item = $this->updateInventoryItem->handle($item, $attributes, $actor);

            if ($availabilityMode === AvailabilityMode::Quantity && $item->last_stock_confirmed_at === null) {
                $item->forceFill(['last_stock_confirmed_at' => now()])->save();
            }
        } else {
            $item = $this->updateInventoryItem->handle($item, $attributes, $actor);

            if ($availabilityMode === AvailabilityMode::Quantity && $data['quantity'] !== null) {
                if ((int) $data['quantity'] !== $item->quantity) {
                    $this->adjustStock->handle(
                        $item,
                        new AdjustStockData(
                            type: MovementType::Import,
                            setQuantity: (int) $data['quantity'],
                            reason: 'Inventory import '.$import->getKey(),
                        ),
                        $actor,
                    );
                } else {
                    $item->forceFill(['last_stock_confirmed_at' => now()])->save();
                }
            }
        }

        $row->forceFill(['inventory_item_id' => $item->getKey()])->save();

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findExisting(InventoryImport $import, InventoryImportRow $row, array $data): ?InventoryItem
    {
        if ($row->inventory_item_id !== null) {
            return InventoryItem::query()
                ->where('organization_id', $import->organization_id)
                ->where('branch_id', $import->branch_id)
                ->find($row->inventory_item_id);
        }

        $query = InventoryItem::query()
            ->where('organization_id', $import->organization_id)
            ->where('branch_id', $import->branch_id);

        if (($data['sku'] ?? null) !== null) {
            return $query->where('sku', $data['sku'])->first();
        }

        if ($row->matched_product_id !== null) {
            $item = (clone $query)->where('product_id', $row->matched_product_id)->first();

            if ($item !== null) {
                return $item;
            }
        }

        return $query
            ->whereRaw('lower(local_name) = ?', [mb_strtolower((string) $data['local_name'])])
            ->where('unit', (string) $data['unit'])
            ->first();
    }
}
