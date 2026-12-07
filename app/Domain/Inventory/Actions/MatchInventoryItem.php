<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Inventory\DTOs\MatchInventoryItemData;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MatchInventoryItem
{
    public function __construct(private readonly PublishListing $publishListing) {}

    public function handle(InventoryItem $item, MatchInventoryItemData $data, User $actor): InventoryItem
    {
        return DB::transaction(function () use ($item, $data, $actor): InventoryItem {
            $medicine = Medicine::query()->findOrFail($data->medicineId);
            $product = $data->productId !== null
                ? MedicineProduct::query()->findOrFail($data->productId)
                : null;

            if ($product !== null && $product->medicine_id !== $medicine->getKey()) {
                throw ValidationException::withMessages([
                    'product_id' => ['The selected product does not belong to the selected medicine.'],
                ]);
            }

            $before = $item->only(['medicine_id', 'product_id', 'match_status']);

            $item->medicine_id = $medicine->getKey();
            $item->product_id = $product?->getKey();
            $item->match_status = MatchStatus::Confirmed;
            $item->save();

            $organization = Organization::query()->findOrFail($item->organization_id);

            $this->publishListing->handle($item);

            AuditLog::record(
                $actor,
                AuditAction::INVENTORY_MATCHED,
                $item,
                $before,
                $item->only(['medicine_id', 'product_id', 'match_status']),
                $organization,
            );

            return $item->refresh()->load(['medicine.ingredients', 'product', 'publicListing']);
        });
    }
}
