<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Inventory\Actions\PublishListing;
use App\Domain\Inventory\Models\InventoryItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ReconcileListings extends Command
{
    protected $signature = 'listings:reconcile';

    protected $description = 'Repair public listings from published inventory and remove orphan listings';

    public function handle(PublishListing $publishListing): int
    {
        $repaired = 0;

        // System job: no tenant context by design, so all organizations are reconciled.
        InventoryItem::query()
            ->withoutGlobalScope('organization')
            ->with('organization')
            ->cursor()
            ->each(function (InventoryItem $item) use ($publishListing, &$repaired): void {
                if ($item->medicine_id === null && $item->is_published) {
                    $item->is_published = false;
                    $item->save();
                }

                $publishListing->handle($item);
                $repaired++;
            });

        $orphans = DB::table('public_listings')
            ->whereNotIn('inventory_item_id', InventoryItem::query()->select('id'))
            ->delete();

        $this->info("Reconciled {$repaired} inventory items; removed {$orphans} orphan listings.");

        return self::SUCCESS;
    }
}
