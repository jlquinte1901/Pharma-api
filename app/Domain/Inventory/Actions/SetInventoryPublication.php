<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\Exceptions\InventoryNotMatchedException;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SetInventoryPublication
{
    public function __construct(private readonly PublishListing $publishListing) {}

    /**
     * @param  array<int, string>  $itemIds
     * @return Collection<int, InventoryItem>
     */
    public function handle(Branch $branch, array $itemIds, bool $published, User $actor): Collection
    {
        $itemIds = array_values(array_unique($itemIds));

        return DB::transaction(function () use ($branch, $itemIds, $published, $actor): Collection {
            $items = InventoryItem::query()
                ->with('organization')
                ->where('branch_id', $branch->getKey())
                ->whereIn('id', $itemIds)
                ->get();

            if ($items->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'item_ids' => ['One or more inventory items do not belong to this branch.'],
                ]);
            }

            if ($published) {
                foreach ($items as $item) {
                    if ($item->medicine_id === null) {
                        throw new InventoryNotMatchedException(
                            "Inventory item '{$item->local_name}' must be matched to a medicine before it can be published.",
                        );
                    }
                }
            }

            foreach ($items as $item) {
                $item->is_published = $published;
                $item->save();

                if ($published) {
                    $this->publishListing->handle($item);
                } else {
                    PublicListing::query()->where('inventory_item_id', $item->getKey())->delete();
                }

                AuditLog::record(
                    $actor,
                    $published ? AuditAction::INVENTORY_PUBLISHED : AuditAction::INVENTORY_UNPUBLISHED,
                    $item,
                    ['is_published' => ! $published],
                    ['is_published' => $published],
                    $item->organization,
                );
            }

            return $items->load(['medicine.ingredients', 'product', 'publicListing']);
        });
    }
}
