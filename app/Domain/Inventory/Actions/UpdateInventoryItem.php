<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateInventoryItem
{
    public function __construct(private readonly PublishListing $publishListing) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(InventoryItem $item, array $attributes, User $actor): InventoryItem
    {
        return DB::transaction(function () use ($item, $attributes, $actor): InventoryItem {
            $before = $item->only([
                'local_name',
                'sku',
                'unit',
                'price',
                'low_stock_threshold',
                'availability_mode',
                'manual_status',
            ]);

            $item->fill($attributes);

            if ($item->availability_mode === AvailabilityMode::Quantity) {
                $item->manual_status = null;
            }

            if ($item->isDirty()) {
                $item->save();
            }

            $organization = Organization::query()->findOrFail($item->organization_id);

            $this->publishListing->handle($item);

            AuditLog::record(
                $actor,
                AuditAction::INVENTORY_UPDATED,
                $item,
                $before,
                $item->only(array_keys($before)),
                $organization,
            );

            return $item->refresh()->load(['medicine.ingredients', 'product', 'publicListing']);
        });
    }
}
