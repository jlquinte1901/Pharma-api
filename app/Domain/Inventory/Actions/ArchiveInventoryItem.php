<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ArchiveInventoryItem
{
    public function handle(InventoryItem $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            $organization = Organization::query()->findOrFail($item->organization_id);
            PublicListing::query()->where('inventory_item_id', $item->getKey())->delete();

            AuditLog::record(
                $actor,
                AuditAction::INVENTORY_ARCHIVED,
                $item,
                $item->only(['local_name', 'quantity', 'is_published']),
                [],
                $organization,
            );

            $item->delete();
        });
    }
}
