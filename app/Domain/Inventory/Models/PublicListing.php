<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $branch_id
 * @property string $inventory_item_id
 * @property string $medicine_id
 * @property string|null $product_id
 * @property Availability $availability
 * @property string|null $price
 * @property Carbon|null $last_stock_confirmed_at
 * @property Carbon $published_at
 * @property-read InventoryItem $inventoryItem
 * @property-read Branch $branch
 * @property-read Medicine $medicine
 * @property-read MedicineProduct|null $product
 */
#[Fillable([
    'organization_id',
    'branch_id',
    'inventory_item_id',
    'medicine_id',
    'product_id',
    'availability',
    'price',
    'last_stock_confirmed_at',
    'published_at',
])]
class PublicListing extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'availability' => Availability::class,
            'price' => 'decimal:2',
            'last_stock_confirmed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * @return BelongsTo<MedicineProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MedicineProduct::class, 'product_id');
    }
}
